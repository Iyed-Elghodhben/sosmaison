<?php

namespace Tests\Feature;

use App\Modules\Common\Models\ServiceCategory;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NeighbourTest extends TestCase
{
    use RefreshDatabase;

    private ServiceCategory $category;
    private array $artisan;
    private array $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = $this->seedCategory('plomberie');
        $this->viewer = $this->registerAndLogin('particulier');
        $this->artisan = $this->registerAndLogin('artisan');
        $this->putJson('/api/v1/profile/artisan', ['lat' => 36.8, 'lng' => 10.18], $this->artisan['headers'])->assertOk();
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$this->category->id]], $this->artisan['headers'])->assertOk();
    }

    private function reviewedBy(array $client, int $rating = 5, float $lat = 36.8): void
    {
        $mission = Mission::create([
            'particulier_id' => $client['user']['id'], 'service_category_id' => $this->category->id,
            'assigned_artisan_id' => $this->artisan['user']['id'], 'description' => 'Fuite', 'pricing_type' => 'fixed',
            'address' => '12 rue Secrete', 'lat' => $lat, 'lng' => 10.18, 'final_amount' => 4321, 'status' => 'reviewed',
        ]);
        Review::create([
            'mission_id' => $mission->id, 'author_id' => $client['user']['id'],
            'target_id' => $this->artisan['user']['id'], 'rating' => $rating,
        ]);
    }

    private function profile(string $query = '?lat=36.8&lng=10.18')
    {
        return $this->getJson('/api/v1/artisans/'.$this->artisan['user']['id'].$query, $this->viewer['headers'])->assertOk();
    }

    public function test_counts_each_happy_nearby_client_once_and_hides_a_single_one()
    {
        $first = $this->registerAndLogin('particulier');
        $this->reviewedBy($first);
        $this->reviewedBy($first);
        $this->profile()->assertJsonPath('data.neighbour_count', 0);

        $this->reviewedBy($this->registerAndLogin('particulier'), rating: 4);
        $this->profile()->assertJsonPath('data.neighbour_count', 2);

        // None of these count: unhappy, too far, or the viewer themselves.
        $this->reviewedBy($this->registerAndLogin('particulier'), rating: 3);
        $this->reviewedBy($this->registerAndLogin('particulier'), lat: 35.82);
        $this->reviewedBy($this->viewer);
        $this->profile()->assertJsonPath('data.neighbour_count', 2);
        $this->profile('?lat=35.82&lng=10.18')->assertJsonPath('data.neighbour_count', 0);
    }

    public function test_shown_in_search_and_on_quotes_and_defaults_to_the_last_mission()
    {
        $this->reviewedBy($this->registerAndLogin('particulier'));
        $this->reviewedBy($this->registerAndLogin('particulier'));
        $this->profile('')->assertJsonPath('data.neighbour_count', 0);

        $this->getJson("/api/v1/artisans?category_id={$this->category->id}&lat=36.8&lng=10.18", $this->viewer['headers'])
            ->assertOk()->assertJsonPath('data.0.neighbour_count', 2);

        $id = $this->postJson('/api/v1/missions', [
            'service_category_id' => $this->category->id, 'description' => 'Fuite', 'pricing_type' => 'fixed',
            'lat' => 36.8, 'lng' => 10.18,
        ], $this->viewer['headers'])->json('data.id');
        $this->postJson("/api/v1/missions/{$id}/quotes", ['amount' => 50], $this->artisan['headers'])->assertCreated();

        $this->getJson("/api/v1/missions/{$id}", $this->viewer['headers'])->assertJsonPath('data.quotes.0.neighbour_count', 2);
        $this->profile('')->assertJsonPath('data.neighbour_count', 2);
    }

    public function test_public_profile_never_reveals_past_clients()
    {
        $this->reviewedBy($this->registerAndLogin('particulier'));

        $response = $this->profile()->assertJsonCount(1, 'data.completed_missions')
            ->assertJsonPath('data.completed_missions.0.description', 'Fuite')
            ->assertJsonPath('data.completed_missions.0.service_category.slug', 'plomberie');

        $this->assertEqualsCanonicalizing(
            ['id', 'service_category_id', 'description', 'ended_at', 'service_category'],
            array_keys($response->json('data.completed_missions.0'))
        );
        $this->assertStringNotContainsString('Secrete', $response->getContent());
    }
}
