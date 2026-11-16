<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArtisanBrowseTest extends TestCase
{
    use RefreshDatabase;

    public function test_browse_returns_artisans_in_category_within_radius_sorted_by_distance()
    {
        $category = $this->seedCategory('plomberie');
        $otherCategory = $this->seedCategory('electricite');

        $near = $this->registerAndLogin('artisan');
        $far = $this->registerAndLogin('artisan');
        $wrongCategory = $this->registerAndLogin('artisan');
        $particulier = $this->registerAndLogin('particulier');

        $this->putJson('/api/v1/profile/artisan', ['lat' => 36.82, 'lng' => 10.18], $near['headers'])->assertOk();
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$category->id]], $near['headers'])->assertOk();

        $this->putJson('/api/v1/profile/artisan', ['lat' => 35.8256, 'lng' => 10.6411], $far['headers'])->assertOk();
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$category->id]], $far['headers'])->assertOk();

        $this->putJson('/api/v1/profile/artisan', ['lat' => 36.8065, 'lng' => 10.1815], $wrongCategory['headers'])->assertOk();
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$otherCategory->id]], $wrongCategory['headers'])->assertOk();

        $response = $this->getJson(
            '/api/v1/artisans?category_id='.$category->id.'&lat=36.8065&lng=10.1815&radius_km=20',
            $particulier['headers']
        );

        $response->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame($near['user']['id'], $response->json('data.0.user_id'));
        $this->assertArrayHasKey('distance_km', $response->json('data.0'));
    }

    public function test_browse_requires_category_and_coordinates()
    {
        $particulier = $this->registerAndLogin('particulier');

        $this->getJson('/api/v1/artisans', $particulier['headers'])
            ->assertStatus(422);
    }
}
