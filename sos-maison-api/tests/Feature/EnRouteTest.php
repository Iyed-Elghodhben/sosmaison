<?php

namespace Tests\Feature;

use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Models\Quote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnRouteTest extends TestCase
{
    use RefreshDatabase;

    /** Build an accepted hourly mission with $artisan assigned to $client. */
    private function acceptedMission(array $client, array $artisan): Mission
    {
        $category = $this->seedCategory('plomberie');
        $mission = Mission::create([
            'particulier_id' => $client['user']['id'],
            'service_category_id' => $category->id,
            'description' => 'Test',
            'pricing_type' => 'hourly',
            'budget_hours' => 2,
            'lat' => 36.8065, 'lng' => 10.1815,
            'status' => 'accepted',
            'assigned_artisan_id' => $artisan['user']['id'],
            'assigned_at' => now(),
        ]);
        Quote::create(['mission_id' => $mission->id, 'artisan_id' => $artisan['user']['id'], 'proposed_hourly_rate' => 30, 'status' => 'accepted']);

        return $mission;
    }

    public function test_assigned_artisan_can_go_en_route_and_then_arrive()
    {
        $client = $this->registerAndLogin('particulier');
        $artisan = $this->registerAndLogin('artisan');
        $mission = $this->acceptedMission($client, $artisan);

        $this->postJson("/api/v1/missions/{$mission->id}/en-route", [], $artisan['headers'])->assertOk();
        $this->assertNotNull($mission->fresh()->en_route_at);

        // The client sees it on the mission.
        $this->getJson("/api/v1/missions/{$mission->id}", $client['headers'])
            ->assertOk()->assertJsonPath('data.en_route_at', fn ($v) => $v !== null);

        $this->postJson("/api/v1/missions/{$mission->id}/arrived", [], $artisan['headers'])->assertOk();
        $this->assertNull($mission->fresh()->en_route_at);
    }

    public function test_starting_the_timer_clears_en_route()
    {
        $client = $this->registerAndLogin('particulier');
        $artisan = $this->registerAndLogin('artisan');
        $mission = $this->acceptedMission($client, $artisan);

        $this->postJson("/api/v1/missions/{$mission->id}/en-route", [], $artisan['headers'])->assertOk();
        $this->postJson("/api/v1/missions/{$mission->id}/start", [], $artisan['headers'])->assertOk();

        $fresh = $mission->fresh();
        $this->assertSame('in_progress', $fresh->status);
        $this->assertNull($fresh->en_route_at);
    }

    public function test_only_the_assigned_artisan_can_go_en_route()
    {
        $client = $this->registerAndLogin('particulier');
        $artisan = $this->registerAndLogin('artisan');
        $other = $this->registerAndLogin('artisan');
        $mission = $this->acceptedMission($client, $artisan);

        $this->postJson("/api/v1/missions/{$mission->id}/en-route", [], $other['headers'])->assertStatus(403);
        $this->postJson("/api/v1/missions/{$mission->id}/en-route", [], $client['headers'])->assertForbidden();
    }

    public function test_cannot_go_en_route_before_acceptance()
    {
        $client = $this->registerAndLogin('particulier');
        $artisan = $this->registerAndLogin('artisan');
        $mission = $this->acceptedMission($client, $artisan);
        $mission->update(['status' => 'assigned']);

        $this->postJson("/api/v1/missions/{$mission->id}/en-route", [], $artisan['headers'])->assertStatus(409);
    }
}
