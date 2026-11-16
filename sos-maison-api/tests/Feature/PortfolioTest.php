<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    public function test_artisan_can_add_a_project_with_multiple_photos()
    {
        Storage::fake('public');

        $artisan = $this->registerAndLogin('artisan');

        $response = $this->post('/api/v1/profile/artisan/portfolio', [
            'photos' => [
                UploadedFile::fake()->image('before.jpg'),
                UploadedFile::fake()->image('after.jpg'),
            ],
            'caption' => 'Rénovation salle de bain',
        ], $artisan['headers']);

        $response->assertCreated()
            ->assertJsonPath('data.caption', 'Rénovation salle de bain')
            ->assertJsonCount(2, 'data.items');

        foreach ($response->json('data.items') as $item) {
            Storage::disk('public')->assertExists($item['image_path']);
        }
    }

    public function test_artisan_can_remove_a_whole_project_and_its_photos()
    {
        Storage::fake('public');

        $artisan = $this->registerAndLogin('artisan');

        $response = $this->post('/api/v1/profile/artisan/portfolio', [
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ], $artisan['headers'])->assertCreated();

        $projectId = $response->json('data.id');
        $paths = array_column($response->json('data.items'), 'image_path');

        $this->deleteJson("/api/v1/profile/artisan/portfolio/{$projectId}", [], $artisan['headers'])->assertOk();

        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_artisan_can_remove_a_single_photo_from_a_project()
    {
        Storage::fake('public');

        $artisan = $this->registerAndLogin('artisan');

        $response = $this->post('/api/v1/profile/artisan/portfolio', [
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ], $artisan['headers'])->assertCreated();

        $items = $response->json('data.items');
        $keptPath = $items[1]['image_path'];

        $this->deleteJson("/api/v1/profile/artisan/portfolio/items/{$items[0]['id']}", [], $artisan['headers'])
            ->assertOk();

        Storage::disk('public')->assertMissing($items[0]['image_path']);
        Storage::disk('public')->assertExists($keptPath);
    }

    public function test_particulier_cannot_add_a_portfolio_project()
    {
        Storage::fake('public');

        $particulier = $this->registerAndLogin('particulier');

        $this->post('/api/v1/profile/artisan/portfolio', [
            'photos' => [UploadedFile::fake()->image('job.jpg')],
        ], $particulier['headers'])->assertStatus(403);
    }

    public function test_public_artisan_profile_includes_portfolio_projects_and_completed_missions()
    {
        Storage::fake('public');

        $artisan = $this->registerAndLogin('artisan');
        $particulier = $this->registerAndLogin('particulier');

        $this->post('/api/v1/profile/artisan/portfolio', [
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
            'caption' => 'Fuite réparée',
        ], $artisan['headers'])->assertCreated();

        $response = $this->getJson('/api/v1/artisans/'.$artisan['user']['id'], $particulier['headers']);

        $response->assertOk()
            ->assertJsonCount(1, 'data.user.artisan_profile.portfolio_projects')
            ->assertJsonPath('data.user.artisan_profile.portfolio_projects.0.caption', 'Fuite réparée')
            ->assertJsonCount(2, 'data.user.artisan_profile.portfolio_projects.0.items')
            ->assertJsonPath('data.completed_missions', []);
    }
}
