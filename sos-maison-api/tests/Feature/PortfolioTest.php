<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    public function test_artisan_can_add_and_remove_a_portfolio_photo()
    {
        Storage::fake('public');

        $artisan = $this->registerAndLogin('artisan');

        $response = $this->post('/api/v1/profile/artisan/portfolio', [
            'photo' => UploadedFile::fake()->image('job.jpg'),
            'caption' => 'Salle de bain refaite',
        ], $artisan['headers']);

        $response->assertCreated()->assertJsonPath('data.caption', 'Salle de bain refaite');
        $itemId = $response->json('data.id');
        $path = $response->json('data.image_path');
        Storage::disk('public')->assertExists($path);

        $this->deleteJson("/api/v1/profile/artisan/portfolio/{$itemId}", [], $artisan['headers'])
            ->assertOk();
        Storage::disk('public')->assertMissing($path);
    }

    public function test_particulier_cannot_add_a_portfolio_photo()
    {
        Storage::fake('public');

        $particulier = $this->registerAndLogin('particulier');

        $this->post('/api/v1/profile/artisan/portfolio', [
            'photo' => UploadedFile::fake()->image('job.jpg'),
        ], $particulier['headers'])->assertStatus(403);
    }

    public function test_public_artisan_profile_includes_portfolio_and_completed_missions()
    {
        Storage::fake('public');
        $category = $this->seedCategory('plomberie');

        $artisan = $this->registerAndLogin('artisan');
        $particulier = $this->registerAndLogin('particulier');

        $this->post('/api/v1/profile/artisan/portfolio', [
            'photo' => UploadedFile::fake()->image('job.jpg'),
            'caption' => 'Fuite réparée',
        ], $artisan['headers'])->assertCreated();

        $response = $this->getJson('/api/v1/artisans/'.$artisan['user']['id'], $particulier['headers']);

        $response->assertOk()
            ->assertJsonCount(1, 'data.user.artisan_profile.portfolio_items')
            ->assertJsonPath('data.user.artisan_profile.portfolio_items.0.caption', 'Fuite réparée')
            ->assertJsonPath('data.completed_missions', []);
    }
}
