<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MissionFixedPriceFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_fixed_price_mission_lifecycle()
    {
        $category = $this->seedCategory('plomberie');

        $particulier = $this->registerAndLogin('particulier');
        $artisan = $this->registerAndLogin('artisan');

        $this->putJson('/api/v1/profile/artisan', [
            'lat' => 36.8065, 'lng' => 10.1815, 'intervention_radius_km' => 15,
        ], $artisan['headers'])->assertOk();
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$category->id]], $artisan['headers'])->assertOk();

        $mission = $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id,
            'description' => 'Installer un évier',
            'pricing_type' => 'fixed',
            'budget_amount' => 100,
            'lat' => 36.8065,
            'lng' => 10.1815,
        ], $particulier['headers'])->assertCreated()->json('data');

        $quote = $this->postJson("/api/v1/missions/{$mission['id']}/quotes", [
            'amount' => 90,
        ], $artisan['headers'])->assertCreated()->json('data');

        $this->postJson("/api/v1/missions/{$mission['id']}/quotes/{$quote['id']}/accept", [], $particulier['headers'])
            ->assertOk()->assertJsonPath('data.status', 'assigned');

        $this->postJson("/api/v1/missions/{$mission['id']}/assignment/accept", [], $artisan['headers'])
            ->assertOk()->assertJsonPath('data.status', 'accepted');

        $this->postJson("/api/v1/missions/{$mission['id']}/end", [], $particulier['headers'])
            ->assertOk()->assertJsonPath('data.status', 'pending_completion');

        $this->postJson("/api/v1/missions/{$mission['id']}/submit-amount", [
            'amount' => 95,
        ], $artisan['headers'])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_completion')
            ->assertJsonPath('data.final_amount_proposed', 95);

        $this->postJson("/api/v1/missions/{$mission['id']}/confirm-amount", [], $particulier['headers'])
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.final_amount', 95);
    }

    public function test_particulier_cannot_confirm_amount_before_artisan_proposes_it()
    {
        $category = $this->seedCategory('plomberie');
        $particulier = $this->registerAndLogin('particulier');
        $artisan = $this->registerAndLogin('artisan');

        $mission = $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id,
            'description' => 'Test',
            'pricing_type' => 'fixed',
            'budget_amount' => 50,
            'lat' => 36.8, 'lng' => 10.1,
        ], $particulier['headers'])->json('data');

        $quote = $this->postJson("/api/v1/missions/{$mission['id']}/quotes", ['amount' => 50], $artisan['headers'])->json('data');
        $this->postJson("/api/v1/missions/{$mission['id']}/quotes/{$quote['id']}/accept", [], $particulier['headers']);
        $this->postJson("/api/v1/missions/{$mission['id']}/assignment/accept", [], $artisan['headers']);
        $this->postJson("/api/v1/missions/{$mission['id']}/end", [], $particulier['headers']);

        $this->postJson("/api/v1/missions/{$mission['id']}/confirm-amount", [], $particulier['headers'])
            ->assertStatus(409);
    }
}
