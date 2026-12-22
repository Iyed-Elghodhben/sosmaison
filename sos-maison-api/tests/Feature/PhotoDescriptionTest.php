<?php

namespace Tests\Feature;

use Anthropic\Client;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PhotoDescriptionTest extends TestCase
{
    use RefreshDatabase;

    /** Requests that would have gone to Claude. */
    private array $sent = [];

    /** Real SDK, fake network: the request body checked is the one Claude would get. */
    private function fakeClaude(Response ...$responses): void
    {
        config(['services.anthropic.key' => 'test-key']);

        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->sent));

        $this->app->instance(Client::class, new Client(
            apiKey: 'test-key',
            requestOptions: ['transporter' => new HttpClient(['handler' => $stack, 'http_errors' => false]), 'maxRetries' => 0],
        ));
    }

    private function answer(array $json, string $stopReason = 'end_turn'): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-6',
            'content' => [['type' => 'text', 'text' => json_encode($json)]],
            'stop_reason' => $stopReason, 'stop_sequence' => null,
            'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
        ]));
    }

    private function describe(array $user, array $data = [], string $locale = 'fr')
    {
        return $this->post('/api/v1/missions/describe-photo', $data + [
            'photo' => UploadedFile::fake()->image('leak.jpg', 40, 30),
        ], $user['headers'] + ['Accept' => 'application/json', 'Accept-Language' => $locale]);
    }

    public function test_photo_becomes_a_suggested_trade_and_description()
    {
        $this->seedCategory('electricite');
        $plumbing = $this->seedCategory('plomberie');
        $this->fakeClaude($this->answer(['category' => 'plomberie', 'description' => 'Fuite sous l\'évier.']));

        $this->describe($this->registerAndLogin('particulier'), ['note' => 'depuis hier soir'], 'ar')
            ->assertOk()
            ->assertExactJson(['status' => 'success', 'message' => '', 'data' => [
                'service_category_id' => $plumbing->id,
                'description' => 'Fuite sous l\'évier.',
            ]]);

        $body = json_decode((string) $this->sent[0]['request']->getBody(), true);
        $this->assertSame('claude-opus-5-6', $body['model']);
        $this->assertSame('image/jpeg', $body['messages'][0]['content'][0]['source']['media_type']);
        $this->assertNotEmpty($body['messages'][0]['content'][0]['source']['data']);
        $this->assertStringContainsString('depuis hier soir', $body['messages'][0]['content'][1]['text']);
        $this->assertStringContainsString('in Arabic', $body['system']);
        $this->assertSame(
            ['electricite', 'plomberie'],
            $body['output_config']['format']['schema']['properties']['category']['anyOf'][0]['enum']
        );
        $this->assertDatabaseCount('missions', 0);
    }

    public function test_photo_with_nothing_to_repair_suggests_nothing()
    {
        $this->seedCategory();
        $this->fakeClaude($this->answer(['category' => null, 'description' => null]));

        $this->describe($this->registerAndLogin('particulier'))
            ->assertOk()
            ->assertJsonPath('data', ['service_category_id' => null, 'description' => null]);
    }

    public function test_refusals_and_api_errors_are_a_clean_503()
    {
        $this->seedCategory();
        $client = $this->registerAndLogin('particulier');
        $this->fakeClaude(
            $this->answer(['category' => 'plomberie', 'description' => 'x'], 'refusal'),
            new Response(529, ['Content-Type' => 'application/json'], '{"type":"error","error":{"type":"overloaded_error","message":"Overloaded"}}'),
            new Response(401, ['Content-Type' => 'application/json'], '{"type":"error","error":{"type":"authentication_error","message":"invalid x-api-key"}}'),
        );

        foreach (range(1, 3) as $ignored) {
            $this->describe($client)->assertStatus(503)
                ->assertExactJson(['status' => 'error', 'message' => 'Photo description failed, please try again.', 'errors' => []]);
        }
        $this->assertCount(3, $this->sent);
    }

    public function test_feature_is_off_without_a_key()
    {
        $client = $this->registerAndLogin('particulier');

        $this->getJson('/api/v1/missions/describe-photo', $client['headers'])->assertOk()->assertJsonPath('data.available', false);
        $this->describe($client)->assertStatus(503);

        $this->fakeClaude();
        $this->getJson('/api/v1/missions/describe-photo', $client['headers'])->assertOk()->assertJsonPath('data.available', true);
    }

    public function test_only_clients_can_use_it_and_only_with_a_real_photo()
    {
        $this->fakeClaude();

        $this->describe($this->registerAndLogin('artisan'))->assertForbidden();
        $this->describe($this->registerAndLogin('particulier'), ['photo' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
            ->assertStatus(422);
        $this->assertCount(0, $this->sent);
    }

    public function test_calls_are_capped_per_client()
    {
        $this->seedCategory();
        $nothing = ['category' => null, 'description' => null];
        $this->fakeClaude(...array_map(fn () => $this->answer($nothing), range(1, 5)));
        $client = $this->registerAndLogin('particulier');

        foreach (range(1, 4) as $ignored) {
            $this->describe($client)->assertOk();
        }
        $this->describe($client)->assertStatus(429);

        // Someone else isn't affected.
        $this->describe($this->registerAndLogin('particulier'))->assertOk();
    }
}
