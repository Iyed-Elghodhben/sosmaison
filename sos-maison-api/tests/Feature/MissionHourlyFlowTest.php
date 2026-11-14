<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MissionHourlyFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_hourly_mission_lifecycle_with_decline_and_reassign()
    {
        $category = $this->seedCategory('plomberie');

        $particulier = $this->registerAndLogin('particulier');
        $artisanClose = $this->registerAndLogin('artisan');
        $artisanFar = $this->registerAndLogin('artisan');

        // Close artisan: same spot as the mission, radius 15km.
        $this->putJson('/api/v1/profile/artisan', [
            'lat' => 36.8065, 'lng' => 10.1815, 'intervention_radius_km' => 15, 'hourly_rate' => 20,
        ], $artisanClose['headers'])->assertOk();
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$category->id]], $artisanClose['headers'])->assertOk();

        // Far artisan: different city, same radius — should NOT see the mission.
        $this->putJson('/api/v1/profile/artisan', [
            'lat' => 35.8256, 'lng' => 10.6411, 'intervention_radius_km' => 15, 'hourly_rate' => 20,
        ], $artisanFar['headers'])->assertOk();
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$category->id]], $artisanFar['headers'])->assertOk();

        $mission = $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id,
            'description' => "Fuite d'eau",
            'pricing_type' => 'hourly',
            'budget_hours' => 2,
            'lat' => 36.8065,
            'lng' => 10.1815,
        ], $particulier['headers'])->assertCreated()->json('data');

        $this->getJson('/api/v1/missions/open', $artisanClose['headers'])
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/missions/open', $artisanFar['headers'])
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $quote = $this->postJson("/api/v1/missions/{$mission['id']}/quotes", [
            'proposed_hourly_rate' => 20,
        ], $artisanClose['headers'])->assertCreated()->json('data');

        $this->postJson("/api/v1/missions/{$mission['id']}/quotes/{$quote['id']}/accept", [], $particulier['headers'])
            ->assertOk()
            ->assertJsonPath('data.status', 'assigned');

        // Decline → mission reverts to open, reassignment possible.
        $this->postJson("/api/v1/missions/{$mission['id']}/assignment/decline", [], $artisanClose['headers'])
            ->assertOk()
            ->assertJsonPath('data.status', 'open');

        $quote2 = $this->postJson("/api/v1/missions/{$mission['id']}/quotes", [
            'proposed_hourly_rate' => 20,
        ], $artisanClose['headers'])->assertCreated()->json('data');

        $this->postJson("/api/v1/missions/{$mission['id']}/quotes/{$quote2['id']}/accept", [], $particulier['headers'])
            ->assertOk()
            ->assertJsonPath('data.status', 'assigned');

        $this->postJson("/api/v1/missions/{$mission['id']}/assignment/accept", [], $artisanClose['headers'])
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted');

        $this->postJson("/api/v1/missions/{$mission['id']}/start", [], $artisanClose['headers'])
            ->assertOk()
            ->assertJsonPath('data.status', 'in_progress');

        $ended = $this->postJson("/api/v1/missions/{$mission['id']}/end", [], $particulier['headers'])
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->json('data');

        $this->assertNotNull($ended['final_amount']);
        $this->assertGreaterThanOrEqual(0, $ended['final_amount']);
    }

    public function test_artisan_cannot_submit_quote_on_non_open_mission()
    {
        $category = $this->seedCategory('plomberie');
        $particulier = $this->registerAndLogin('particulier');
        $artisan = $this->registerAndLogin('artisan');

        $mission = $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id,
            'description' => 'Test',
            'pricing_type' => 'hourly',
            'budget_hours' => 1,
            'lat' => 36.8, 'lng' => 10.1,
        ], $particulier['headers'])->json('data');

        $this->postJson("/api/v1/missions/{$mission['id']}/cancel", [], $particulier['headers'])->assertOk();

        $this->postJson("/api/v1/missions/{$mission['id']}/quotes", [
            'proposed_hourly_rate' => 10,
        ], $artisan['headers'])->assertStatus(409);
    }
}
