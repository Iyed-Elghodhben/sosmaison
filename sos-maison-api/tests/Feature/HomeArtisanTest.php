<?php

namespace Tests\Feature;

use App\Modules\Common\Models\Notification;
use App\Modules\Common\Models\ServiceCategory;
use App\Modules\Marketplace\Models\Mission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeArtisanTest extends TestCase
{
    use RefreshDatabase;

    private ServiceCategory $category;
    private array $client;
    private array $plumber;
    private array $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = $this->seedCategory('plomberie');
        $this->client = $this->registerAndLogin('particulier');
        $this->plumber = $this->artisanNearby();
        $this->other = $this->artisanNearby();
    }

    private function artisanNearby(): array
    {
        $artisan = $this->registerAndLogin('artisan');
        $this->putJson('/api/v1/profile/artisan', ['lat' => 36.8, 'lng' => 10.1, 'intervention_radius_km' => 15], $artisan['headers'])->assertOk();
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$this->category->id]], $artisan['headers'])->assertOk();

        return $artisan;
    }

    private function finishedMission(array $artisan, string $status = 'reviewed'): Mission
    {
        return Mission::create([
            'particulier_id' => $this->client['user']['id'], 'service_category_id' => $this->category->id,
            'assigned_artisan_id' => $artisan['user']['id'], 'description' => 'Fuite', 'pricing_type' => 'fixed',
            'address' => 'Rue de Marseille', 'lat' => 36.8, 'lng' => 10.1, 'status' => $status,
        ]);
    }

    private function invite(): string
    {
        $id = $this->postJson('/api/v1/missions', [
            'service_category_id' => $this->category->id, 'description' => 'Encore une fuite',
            'pricing_type' => 'fixed', 'budget_amount' => 80, 'lat' => 36.8, 'lng' => 10.1,
            'invited_artisan_id' => $this->plumber['user']['id'],
        ], $this->client['headers'])->assertCreated()->json('data.id');

        return "/api/v1/missions/{$id}";
    }

    private function assertVisibleToOther(int $count): void
    {
        $this->getJson('/api/v1/missions/open', $this->other['headers'])->assertOk()->assertJsonCount($count, 'data');
        $this->assertSame($count, Notification::where('user_id', $this->other['user']['id'])->where('type', 'mission_posted')->count());
    }

    private function backdate(string $url): void
    {
        Mission::findOrFail(basename($url))->forceFill(['created_at' => now()->subMinutes(Mission::INVITE_MINUTES + 1)])->save();
    }

    public function test_client_keeps_one_artisan_per_trade_and_can_remove_them()
    {
        $first = $this->finishedMission($this->plumber);
        $second = $this->finishedMission($this->other);

        $this->postJson('/api/v1/home-artisans', ['mission_id' => $first->id], $this->client['headers'])->assertCreated();
        $this->getJson("/api/v1/missions/{$first->id}", $this->client['headers'])->assertJsonPath('data.is_home_artisan', true);
        $this->postJson('/api/v1/home-artisans', ['mission_id' => $second->id], $this->client['headers'])->assertCreated();

        $list = $this->getJson('/api/v1/home-artisans', $this->client['headers'])->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.artisan.id', $this->other['user']['id'])
            ->assertJsonPath('data.0.category.slug', 'plomberie')
            ->assertJsonPath('data.0.last_location.address', 'Rue de Marseille');

        $stranger = $this->registerAndLogin('particulier');
        $this->deleteJson('/api/v1/home-artisans/'.$list->json('data.0.id'), [], $stranger['headers'])->assertNotFound();
        $this->deleteJson('/api/v1/home-artisans/'.$list->json('data.0.id'), [], $this->client['headers'])->assertOk();
        $this->getJson('/api/v1/home-artisans', $this->client['headers'])->assertJsonCount(0, 'data');
    }

    public function test_only_the_owner_of_a_finished_mission_can_keep_its_artisan()
    {
        $unfinished = $this->finishedMission($this->plumber, 'accepted');
        $this->postJson('/api/v1/home-artisans', ['mission_id' => $unfinished->id], $this->client['headers'])->assertStatus(409);

        $stranger = $this->registerAndLogin('particulier');
        $this->postJson('/api/v1/home-artisans', ['mission_id' => $this->finishedMission($this->plumber)->id], $stranger['headers'])->assertStatus(403);
    }

    public function test_invited_mission_is_reserved_then_released_when_unanswered()
    {
        $url = $this->invite();
        $this->assertVisibleToOther(0);
        $this->postJson("{$url}/quotes", ['amount' => 50], $this->other['headers'])->assertStatus(403);
        $this->postJson("{$url}/interest", [], $this->other['headers'])->assertStatus(403);
        $this->assertNotNull($this->getJson($url, $this->client['headers'])->json('data.invite_expires_at'));

        $this->artisan('missions:release-unanswered-invites');
        $this->assertVisibleToOther(0);

        $this->backdate($url);
        $this->artisan('missions:release-unanswered-invites');
        $this->artisan('missions:release-unanswered-invites');
        $this->assertVisibleToOther(1);
        $this->assertSame(1, Notification::where('user_id', $this->client['user']['id'])->where('type', 'invite_expired')->count());
        $this->postJson("{$url}/quotes", ['amount' => 50], $this->other['headers'])->assertCreated();
        // The invited artisan already knows about it and can still answer.
        $this->assertSame(1, Notification::where('user_id', $this->plumber['user']['id'])->count());
        $this->postJson("{$url}/quotes", ['amount' => 60], $this->plumber['headers'])->assertCreated();
    }

    public function test_an_answered_invite_stays_reserved_until_the_client_opens_it()
    {
        $url = $this->invite();
        $this->postJson("{$url}/interest", [], $this->plumber['headers'])->assertOk();
        $this->backdate($url);
        $this->artisan('missions:release-unanswered-invites');
        $this->assertVisibleToOther(0);
        $this->getJson($url, $this->client['headers'])->assertJsonPath('data.is_reserved', true)->assertJsonPath('data.invite_expires_at', null);

        $this->postJson("{$url}/open-to-all", [], $this->registerAndLogin('particulier')['headers'])->assertStatus(403);
        $this->postJson("{$url}/open-to-all", [], $this->client['headers'])->assertOk();
        $this->assertVisibleToOther(1);
        $this->postJson("{$url}/open-to-all", [], $this->client['headers'])->assertStatus(409);
    }

    public function test_declining_the_invite_releases_it_immediately()
    {
        $url = $this->invite();
        $this->postJson("{$url}/invite/decline", [], $this->other['headers'])->assertStatus(403);
        $this->postJson("{$url}/invite/decline", [], $this->plumber['headers'])->assertOk();

        $this->assertVisibleToOther(1);
        $this->assertSame(1, Notification::where('user_id', $this->client['user']['id'])->where('type', 'invite_declined')->count());
    }

    public function test_declining_the_assignment_of_an_invited_mission_releases_it()
    {
        $url = $this->invite();
        $quoteId = $this->postJson("{$url}/quotes", ['amount' => 60], $this->plumber['headers'])->json('data.id');
        $this->postJson("{$url}/quotes/{$quoteId}/accept", [], $this->client['headers'])->assertOk();
        $this->postJson("{$url}/assignment/decline", [], $this->plumber['headers'])->assertOk();

        $this->assertVisibleToOther(1);
    }
}
