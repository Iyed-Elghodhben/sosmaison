<?php

namespace Tests\Feature;

use App\Modules\Marketplace\Events\MessageSent;
use App\Modules\Marketplace\Events\MissionUpdated;
use App\Modules\Marketplace\Models\Mission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ChatPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private array $particulier;
    private array $artisanA;
    private array $artisanB;
    private int $missionId;

    protected function setUp(): void
    {
        parent::setUp();

        $category = $this->seedCategory('plomberie');
        $this->particulier = $this->registerAndLogin('particulier');
        $this->artisanA = $this->registerAndLogin('artisan');
        $this->artisanB = $this->registerAndLogin('artisan');

        $this->missionId = $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id,
            'description' => 'Fuite',
            'pricing_type' => 'fixed',
            'budget_amount' => 100,
            'lat' => 36.8, 'lng' => 10.1,
        ], $this->particulier['headers'])->assertCreated()->json('data.id');
    }

    private function url(string $suffix = ''): string
    {
        return "/api/v1/missions/{$this->missionId}{$suffix}";
    }

    private function bothInterested(): void
    {
        $this->postJson($this->url('/interest'), [], $this->artisanA['headers'])->assertOk();
        $this->postJson($this->url('/interest'), [], $this->artisanB['headers'])->assertOk();
    }

    public function test_several_artisans_each_get_a_separate_private_thread()
    {
        $this->bothInterested();
        [$a, $b] = [$this->artisanA['user']['id'], $this->artisanB['user']['id']];

        $this->postJson($this->url('/messages'), ['body' => 'from A'], $this->artisanA['headers'])->assertCreated();
        $this->postJson($this->url('/messages'), ['body' => 'to B', 'artisan_id' => $b], $this->particulier['headers'])->assertCreated();

        $this->getJson($this->url('/messages'), $this->artisanA['headers'])
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.body', 'from A');

        // Asking for A's thread explicitly must not work either.
        $this->getJson($this->url("/messages?artisan_id={$a}"), $this->artisanB['headers'])
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.body', 'to B');

        $this->getJson($this->url("/messages?artisan_id={$a}"), $this->particulier['headers'])
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.body', 'from A');

        $this->getJson($this->url(), $this->particulier['headers'])
            ->assertJsonCount(2, 'data.conversations')
            ->assertJsonPath('data.conversations.0.unread_count', 1)
            ->assertJsonPath('data.conversations.1.unread_count', 0);
    }

    public function test_assigned_artisan_cannot_read_an_earlier_artisans_chat()
    {
        $this->bothInterested();
        $this->postJson($this->url('/messages'), ['body' => 'secret A'], $this->artisanA['headers'])->assertCreated();

        $quoteId = $this->postJson($this->url('/quotes'), ['amount' => 90], $this->artisanB['headers'])->json('data.id');
        $this->postJson($this->url("/quotes/{$quoteId}/accept"), [], $this->particulier['headers'])->assertOk();

        $this->getJson($this->url('/messages'), $this->artisanB['headers'])->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($this->url('/messages'), $this->artisanA['headers'])->assertStatus(403);
        // Without artisan_id the client lands on the assigned artisan's thread.
        $this->getJson($this->url('/messages'), $this->particulier['headers'])->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_marking_one_thread_read_leaves_the_other_unread()
    {
        $this->bothInterested();
        $this->postJson($this->url('/messages'), ['body' => 'A'], $this->artisanA['headers'])->assertCreated();
        $this->postJson($this->url('/messages'), ['body' => 'B'], $this->artisanB['headers'])->assertCreated();

        $this->postJson($this->url('/messages/read'), ['artisan_id' => $this->artisanA['user']['id']], $this->particulier['headers'])->assertOk();

        $this->getJson($this->url(), $this->particulier['headers'])
            ->assertJsonPath('data.conversations.0.unread_count', 0)
            ->assertJsonPath('data.conversations.1.unread_count', 1);
    }

    public function test_callable_threads_let_only_the_client_call_before_hiring()
    {
        $this->bothInterested();
        $threadOf = fn (array $artisan) => [['mission_id' => $this->missionId, 'artisan_id' => $artisan['user']['id']]];

        $this->getJson('/api/v1/chat/threads', $this->artisanA['headers'])->assertOk()->assertJsonPath('data', $threadOf($this->artisanA));
        $this->getJson('/api/v1/chat/threads', $this->particulier['headers'])->assertJsonPath('data', []);

        $quoteId = $this->postJson($this->url('/quotes'), ['amount' => 90], $this->artisanB['headers'])->json('data.id');
        $this->postJson($this->url("/quotes/{$quoteId}/accept"), [], $this->particulier['headers'])->assertOk();

        $this->getJson('/api/v1/chat/threads', $this->artisanA['headers'])->assertJsonPath('data', []);
        $this->getJson('/api/v1/chat/threads', $this->artisanB['headers'])->assertJsonPath('data', $threadOf($this->artisanB));
        $this->getJson('/api/v1/chat/threads', $this->particulier['headers'])->assertJsonPath('data', $threadOf($this->artisanB));
    }

    public function test_messages_are_broadcast_on_the_artisans_own_channel()
    {
        Event::fake([MessageSent::class]);
        $this->bothInterested();
        $this->postJson($this->url('/messages'), ['body' => 'A'], $this->artisanA['headers'])->assertCreated();

        $channel = "private-mission.{$this->missionId}.artisan.{$this->artisanA['user']['id']}";
        Event::assertDispatched(MessageSent::class, fn ($e) => (string) $e->broadcastOn() === $channel);
    }

    public function test_mission_updates_reach_every_thread_without_private_data()
    {
        $this->bothInterested();
        $event = new MissionUpdated(Mission::find($this->missionId));

        $this->assertSame([
            "private-mission.{$this->missionId}",
            "private-mission.{$this->missionId}.artisan.{$this->artisanA['user']['id']}",
            "private-mission.{$this->missionId}.artisan.{$this->artisanB['user']['id']}",
        ], array_map('strval', $event->broadcastOn()));
        $this->assertSame(['id', 'status', 'final_amount_proposed', 'en_route_at'], array_keys($event->broadcastWith()['mission']));
    }

    public function test_client_cannot_message_an_artisan_who_did_not_open_a_chat()
    {
        $this->postJson($this->url('/messages'), [
            'body' => 'hello', 'artisan_id' => $this->artisanA['user']['id'],
        ], $this->particulier['headers'])->assertStatus(403);
    }

    public function test_artisan_only_sees_their_own_quote()
    {
        $this->postJson($this->url('/quotes'), ['amount' => 90], $this->artisanA['headers'])->assertCreated();
        $this->postJson($this->url('/quotes'), ['amount' => 80], $this->artisanB['headers'])->assertCreated();

        $this->getJson($this->url(), $this->artisanA['headers'])
            ->assertJsonCount(1, 'data.quotes')
            ->assertJsonPath('data.quotes.0.artisan_id', $this->artisanA['user']['id']);
        $this->getJson($this->url(), $this->particulier['headers'])->assertJsonCount(2, 'data.quotes');
    }

    public function test_id_card_number_is_only_returned_to_its_owner()
    {
        $id = $this->artisanA['user']['id'];
        $this->putJson('/api/v1/profile/artisan', ['id_card_number' => '12345678'], $this->artisanA['headers'])
            ->assertOk()->assertJsonPath('data.id_card_number', '12345678');
        $this->getJson('/api/v1/profile/artisan', $this->artisanA['headers'])->assertJsonPath('data.id_card_number', '12345678');

        $this->postJson("/api/v1/favorites/{$id}/toggle", [], $this->particulier['headers'])->assertOk();
        $this->postJson($this->url('/quotes'), ['amount' => 90], $this->artisanA['headers'])->assertCreated();

        foreach (["/api/v1/artisans/{$id}", '/api/v1/favorites', $this->url()] as $url) {
            $response = $this->getJson($url, $this->particulier['headers'])->assertOk();
            $this->assertStringNotContainsString('12345678', $response->getContent(), $url);
        }
    }
}
