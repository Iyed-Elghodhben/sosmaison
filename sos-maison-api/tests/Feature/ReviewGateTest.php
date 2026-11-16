<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewGateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Drives one hourly mission all the way to `completed` and returns the ids.
     */
    private function completeOneHourlyMission(array $particulier, array $artisan, $category): array
    {
        $mission = $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id,
            'description' => 'Fuite',
            'pricing_type' => 'hourly',
            'budget_hours' => 1,
            'lat' => 36.8, 'lng' => 10.1,
        ], $particulier['headers'])->json('data');

        $quote = $this->postJson("/api/v1/missions/{$mission['id']}/quotes", [
            'proposed_hourly_rate' => 20,
        ], $artisan['headers'])->json('data');

        $this->postJson("/api/v1/missions/{$mission['id']}/quotes/{$quote['id']}/accept", [], $particulier['headers']);
        $this->postJson("/api/v1/missions/{$mission['id']}/assignment/accept", [], $artisan['headers']);
        $this->postJson("/api/v1/missions/{$mission['id']}/start", [], $artisan['headers']);
        $this->postJson("/api/v1/missions/{$mission['id']}/end", [], $particulier['headers']);

        return $mission;
    }

    public function test_review_gate_blocks_mission_creation_and_quote_submission_until_reviewed()
    {
        $category = $this->seedCategory('plomberie');
        $particulier = $this->registerAndLogin('particulier');
        $artisan = $this->registerAndLogin('artisan');

        $this->putJson('/api/v1/profile/artisan', ['lat' => 36.8, 'lng' => 10.1], $artisan['headers']);
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$category->id]], $artisan['headers']);

        $mission = $this->completeOneHourlyMission($particulier, $artisan, $category);

        $this->getJson('/api/v1/reviews/pending', $particulier['headers'])
            ->assertOk()->assertJsonCount(1, 'data');

        // Blocked: particulier cannot create a new mission...
        $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id,
            'description' => 'x',
            'pricing_type' => 'fixed',
            'budget_amount' => 10,
            'lat' => 36.8, 'lng' => 10.1,
        ], $particulier['headers'])->assertStatus(409);

        // ...and artisan cannot submit a new quote.
        $mission2 = $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id,
            'description' => 'another one',
            'pricing_type' => 'hourly',
            'budget_hours' => 1,
            'lat' => 36.8, 'lng' => 10.1,
        ], $this->registerAndLogin('particulier')['headers'])->json('data');

        $this->postJson("/api/v1/missions/{$mission2['id']}/quotes", [
            'proposed_hourly_rate' => 10,
        ], $artisan['headers'])->assertStatus(409);

        // Both review -> gate lifts.
        $this->postJson("/api/v1/missions/{$mission['id']}/reviews", ['rating' => 5], $particulier['headers'])->assertCreated();
        $this->postJson("/api/v1/missions/{$mission['id']}/reviews", ['rating' => 4], $artisan['headers'])->assertCreated();

        $this->getJson("/api/v1/missions/{$mission['id']}", $particulier['headers'])
            ->assertJsonPath('data.status', 'reviewed');

        $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id,
            'description' => 'now allowed',
            'pricing_type' => 'fixed',
            'budget_amount' => 10,
            'lat' => 36.8, 'lng' => 10.1,
        ], $particulier['headers'])->assertCreated();
    }

    public function test_second_review_on_same_mission_by_same_author_is_rejected()
    {
        $category = $this->seedCategory('plomberie');
        $particulier = $this->registerAndLogin('particulier');
        $artisan = $this->registerAndLogin('artisan');
        $this->putJson('/api/v1/profile/artisan', ['lat' => 36.8, 'lng' => 10.1], $artisan['headers']);
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$category->id]], $artisan['headers']);

        $mission = $this->completeOneHourlyMission($particulier, $artisan, $category);

        $this->postJson("/api/v1/missions/{$mission['id']}/reviews", ['rating' => 5], $particulier['headers'])->assertCreated();
        $this->postJson("/api/v1/missions/{$mission['id']}/reviews", ['rating' => 1], $particulier['headers'])->assertStatus(409);
    }

    public function test_artisan_rating_recomputes_after_each_review()
    {
        $category = $this->seedCategory('plomberie');
        $artisan = $this->registerAndLogin('artisan');
        $this->putJson('/api/v1/profile/artisan', ['lat' => 36.8, 'lng' => 10.1], $artisan['headers']);
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$category->id]], $artisan['headers']);

        foreach ([5, 3] as $rating) {
            $particulier = $this->registerAndLogin('particulier');
            $mission = $this->completeOneHourlyMission($particulier, $artisan, $category);
            $this->postJson("/api/v1/missions/{$mission['id']}/reviews", ['rating' => $rating], $particulier['headers'])->assertCreated();
            $this->postJson("/api/v1/missions/{$mission['id']}/reviews", ['rating' => $rating], $artisan['headers'])->assertCreated();
        }

        $this->getJson("/api/v1/artisans/{$artisan['user']['id']}", $artisan['headers'])
            ->assertOk()
            ->assertJsonPath('data.user.artisan_profile.rating_count', 2)
            ->assertJsonPath('data.user.artisan_profile.rating_avg', 4);
    }
}
