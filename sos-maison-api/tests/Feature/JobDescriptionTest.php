<?php

namespace Tests\Feature;

use App\Modules\Marketplace\Services\JobDescriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class JobDescriptionTest extends TestCase
{
    use RefreshDatabase;

    private const NOTHING = ['category' => 'none', 'description' => null];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function fakeGemini(...$responses): void
    {
        config(['services.gemini.key' => 'test-key']);

        $sequence = Http::sequence($responses);
        Http::fake([JobDescriptionService::ENDPOINT => $sequence]);
    }

    private function answer(array $json, string $status = 'completed')
    {
        return Http::response([
            'id' => 'v1_1', 'object' => 'interaction', 'status' => $status,
            'steps' => [
                ['type' => 'thought', 'signature' => 'abc'],
                ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode($json)]]],
            ],
        ]);
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->image('leak.jpg', 40, 30);
    }

    /** Smallest header PHP recognises as webm, which it reports as video. */
    private function voice(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('voice.webm', hex2bin('1a45dfa39f4286810142f7810142f2810442f381084282847765626d').str_repeat("\0", 64));
    }

    private function describe(array $user, array $data, string $locale = 'fr')
    {
        return $this->post('/api/v1/missions/describe', $data, $user['headers'] + ['Accept' => 'application/json', 'Accept-Language' => $locale]);
    }

    public function test_photo_voice_and_note_become_a_suggested_trade_and_description()
    {
        $this->seedCategory('electricite');
        $plumbing = $this->seedCategory('plomberie');
        $this->fakeGemini($this->answer(['category' => 'plomberie', 'description' => 'Fuite sous l\'évier.']));

        $this->describe($this->registerAndLogin('particulier'), [
            'photo' => $this->photo(), 'voice' => $this->voice(), 'note' => 'depuis hier soir',
        ], 'ar')
            ->assertOk()
            ->assertExactJson(['status' => 'success', 'message' => '', 'data' => [
                'service_category_id' => $plumbing->id,
                'description' => 'Fuite sous l\'évier.',
            ]]);

        Http::assertSent(function (Request $request) {
            [$note, $photo, $voice] = $request['input'];
            $this->assertSame(['test-key'], $request->header('x-goog-api-key'));
            $this->assertSame('gemini-3.8-flash', $request['model']);
            $this->assertFalse($request['store']);
            $this->assertStringContainsString('depuis hier soir', $note['text']);
            $this->assertSame(['image', 'image/jpeg'], [$photo['type'], $photo['mime_type']]);
            $this->assertSame(['audio', 'audio/webm'], [$voice['type'], $voice['mime_type']]);
            $this->assertNotEmpty($voice['data']);
            $this->assertStringContainsString('in Arabic', $request['system_instruction']);
            $this->assertSame(['electricite', 'plomberie', 'none'], $request['response_format']['schema']['properties']['category']['enum']);

            return true;
        });
        $this->assertDatabaseCount('missions', 0);
    }

    public function test_voice_alone_is_enough_and_nothing_to_repair_suggests_nothing()
    {
        $this->seedCategory();
        $this->fakeGemini($this->answer(self::NOTHING));

        $this->describe($this->registerAndLogin('particulier'), ['voice' => $this->voice()])
            ->assertOk()
            ->assertJsonPath('data', ['service_category_id' => null, 'description' => null]);
    }

    public function test_a_short_outage_is_retried()
    {
        $this->seedCategory();
        $this->fakeGemini(Http::response([], 503), $this->answer(self::NOTHING));

        $this->describe($this->registerAndLogin('particulier'), ['photo' => $this->photo()])->assertOk();
        Http::assertSentCount(2);
    }

    public function test_unusable_answers_and_api_errors_are_a_clean_503()
    {
        $this->seedCategory();
        $client = $this->registerAndLogin('particulier');
        $this->fakeGemini(
            $this->answer(['category' => 'plomberie', 'description' => 'x'], 'incomplete'),
            Http::response(['error' => ['message' => 'API key not valid']], 400),
            Http::response(['error' => ['message' => 'Quota exceeded']], 429),
        );

        foreach (range(1, 3) as $ignored) {
            $this->describe($client, ['photo' => $this->photo()])->assertStatus(503)
                ->assertExactJson(['status' => 'error', 'message' => 'AI description failed, please try again.', 'errors' => []]);
        }
        Http::assertSentCount(3);
    }

    public function test_feature_is_off_without_a_key()
    {
        $client = $this->registerAndLogin('particulier');

        $this->getJson('/api/v1/missions/describe', $client['headers'])->assertOk()->assertJsonPath('data.available', false);
        $this->describe($client, ['photo' => $this->photo()])->assertStatus(503);

        $this->fakeGemini();
        $this->getJson('/api/v1/missions/describe', $client['headers'])->assertOk()->assertJsonPath('data.available', true);
    }

    public function test_only_clients_can_use_it_and_only_with_a_photo_or_a_recording()
    {
        $this->fakeGemini();
        $client = $this->registerAndLogin('particulier');

        $this->describe($this->registerAndLogin('artisan'), ['photo' => $this->photo()])->assertForbidden();
        $this->describe($client, ['note' => 'fuite'])->assertStatus(422);
        $this->describe($client, ['photo' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertStatus(422);
        $this->describe($client, ['voice' => $this->photo()])->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_calls_are_capped_per_client()
    {
        $this->seedCategory();
        $this->fakeGemini(...array_map(fn () => $this->answer(self::NOTHING), range(1, 5)));
        $client = $this->registerAndLogin('particulier');

        foreach (range(1, 4) as $ignored) {
            $this->describe($client, ['photo' => $this->photo()])->assertOk();
        }
        $this->describe($client, ['photo' => $this->photo()])->assertStatus(429);

        // Someone else isn't affected.
        $this->describe($this->registerAndLogin('particulier'), ['photo' => $this->photo()])->assertOk();
    }
}
