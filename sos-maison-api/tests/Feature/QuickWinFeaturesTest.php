<?php

namespace Tests\Feature;

use App\Modules\Common\Models\ArtisanProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuickWinFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_particulier_can_favorite_and_unfavorite_an_artisan()
    {
        $particulier = $this->registerAndLogin('particulier');
        $artisan = $this->registerAndLogin('artisan');
        $artisanId = $artisan['user']['id'];

        $this->postJson("/api/v1/favorites/{$artisanId}/toggle", [], $particulier['headers'])
            ->assertOk()
            ->assertJsonPath('data.favorited', true);

        $this->getJson('/api/v1/favorites', $particulier['headers'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $artisanId);

        $this->postJson("/api/v1/favorites/{$artisanId}/toggle", [], $particulier['headers'])
            ->assertOk()
            ->assertJsonPath('data.favorited', false);

        $this->getJson('/api/v1/favorites', $particulier['headers'])->assertJsonCount(0, 'data');
    }

    public function test_public_artisan_profile_reports_favorited_status()
    {
        $particulier = $this->registerAndLogin('particulier');
        $artisan = $this->registerAndLogin('artisan');
        $artisanId = $artisan['user']['id'];

        $this->getJson("/api/v1/artisans/{$artisanId}", $particulier['headers'])
            ->assertJsonPath('data.is_favorited', false);

        $this->postJson("/api/v1/favorites/{$artisanId}/toggle", [], $particulier['headers'])->assertOk();

        $this->getJson("/api/v1/artisans/{$artisanId}", $particulier['headers'])
            ->assertJsonPath('data.is_favorited', true);
    }

    public function test_artisan_can_manage_quote_templates()
    {
        $artisan = $this->registerAndLogin('artisan');

        $created = $this->postJson('/api/v1/profile/artisan/quote-templates', [
            'label' => 'Dispo aujourd\'hui',
            'message' => 'Je suis disponible aujourd\'hui, 25 DT/h.',
        ], $artisan['headers'])->assertCreated()->json('data');

        $this->getJson('/api/v1/profile/artisan/quote-templates', $artisan['headers'])
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->deleteJson("/api/v1/profile/artisan/quote-templates/{$created['id']}", [], $artisan['headers'])
            ->assertOk();

        $this->getJson('/api/v1/profile/artisan/quote-templates', $artisan['headers'])
            ->assertJsonCount(0, 'data');
    }

    public function test_artisan_cannot_delete_another_artisans_quote_template()
    {
        $artisanA = $this->registerAndLogin('artisan');
        $artisanB = $this->registerAndLogin('artisan');

        $created = $this->postJson('/api/v1/profile/artisan/quote-templates', [
            'label' => 'Test', 'message' => 'Message test',
        ], $artisanA['headers'])->json('data');

        $this->deleteJson("/api/v1/profile/artisan/quote-templates/{$created['id']}", [], $artisanB['headers'])
            ->assertStatus(404);
    }

    public function test_artisan_stats_endpoint_returns_expected_shape()
    {
        $artisan = $this->registerAndLogin('artisan');

        $this->getJson('/api/v1/profile/artisan/stats', $artisan['headers'])
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['completed_count', 'total_earned', 'this_month_earned', 'rating_avg', 'rating_count', 'badges'],
            ])
            ->assertJsonPath('data.completed_count', 0);
    }

    public function test_artisan_with_high_rating_gets_top_rated_badge()
    {
        $artisan = $this->registerAndLogin('artisan');
        ArtisanProfile::where('user_id', $artisan['user']['id'])->update(['rating_avg' => 4.8, 'rating_count' => 5]);

        $this->getJson('/api/v1/profile/artisan/stats', $artisan['headers'])
            ->assertOk()
            ->assertJsonPath('data.badges', ['top_rated']);
    }

    public function test_mission_can_be_created_with_a_photo()
    {
        Storage::fake('public');

        $particulier = $this->registerAndLogin('particulier');
        $category = $this->seedCategory();

        $response = $this->post('/api/v1/missions', [
            'service_category_id' => $category->id,
            'description' => 'Fuite sous l\'évier',
            'pricing_type' => 'hourly',
            'budget_hours' => 2,
            'lat' => 36.8,
            'lng' => 10.18,
            'photo' => UploadedFile::fake()->image('leak.jpg'),
        ], $particulier['headers']);

        $response->assertCreated();
        $photoPath = $response->json('data.photo_path');
        $this->assertNotNull($photoPath);
        $this->assertNotNull($response->json('data.photo_url'));
        Storage::disk('public')->assertExists($photoPath);
    }

    public function test_posting_a_mission_notifies_matching_available_artisans_only()
    {
        $category = $this->seedCategory('plomberie');
        $otherCategory = $this->seedCategory('electricite');

        $particulier = $this->registerAndLogin('particulier');
        $matching = $this->registerAndLogin('artisan');
        $wrongCategory = $this->registerAndLogin('artisan');
        $tooFar = $this->registerAndLogin('artisan');
        $unavailable = $this->registerAndLogin('artisan');

        $this->putJson('/api/v1/profile/artisan', [
            'lat' => 36.8065, 'lng' => 10.1815, 'intervention_radius_km' => 15,
        ], $matching['headers'])->assertOk();
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$category->id]], $matching['headers'])->assertOk();

        $this->putJson('/api/v1/profile/artisan', [
            'lat' => 36.8065, 'lng' => 10.1815, 'intervention_radius_km' => 15,
        ], $wrongCategory['headers'])->assertOk();
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$otherCategory->id]], $wrongCategory['headers'])->assertOk();

        $this->putJson('/api/v1/profile/artisan', [
            'lat' => 35.8256, 'lng' => 10.6411, 'intervention_radius_km' => 15,
        ], $tooFar['headers'])->assertOk();
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$category->id]], $tooFar['headers'])->assertOk();

        $this->putJson('/api/v1/profile/artisan', [
            'lat' => 36.8065, 'lng' => 10.1815, 'intervention_radius_km' => 15, 'availability_status' => 'offline',
        ], $unavailable['headers'])->assertOk();
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$category->id]], $unavailable['headers'])->assertOk();

        $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id,
            'description' => "Fuite d'eau sous l'évier",
            'pricing_type' => 'hourly',
            'budget_hours' => 2,
            'lat' => 36.8065,
            'lng' => 10.1815,
        ], $particulier['headers'])->assertCreated();

        $this->getJson('/api/v1/notifications', $matching['headers'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'mission_posted');

        $this->getJson('/api/v1/notifications', $wrongCategory['headers'])->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/notifications', $tooFar['headers'])->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/notifications', $unavailable['headers'])->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_stale_assignment_auto_expires_and_reopens_the_mission()
    {
        $category = $this->seedCategory('plomberie');

        $particulier = $this->registerAndLogin('particulier');
        $slowArtisan = $this->registerAndLogin('artisan');
        $backupArtisan = $this->registerAndLogin('artisan');

        foreach ([$slowArtisan, $backupArtisan] as $artisan) {
            $this->putJson('/api/v1/profile/artisan', [
                'lat' => 36.8065, 'lng' => 10.1815, 'intervention_radius_km' => 15,
            ], $artisan['headers'])->assertOk();
            $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$category->id]], $artisan['headers'])->assertOk();
        }

        $mission = $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id,
            'description' => "Fuite d'eau",
            'pricing_type' => 'hourly',
            'budget_hours' => 2,
            'lat' => 36.8065,
            'lng' => 10.1815,
        ], $particulier['headers'])->assertCreated()->json('data');

        $quote = $this->postJson("/api/v1/missions/{$mission['id']}/quotes", [
            'proposed_hourly_rate' => 20,
        ], $slowArtisan['headers'])->assertCreated()->json('data');

        $this->postJson("/api/v1/missions/{$mission['id']}/quotes/{$quote['id']}/accept", [], $particulier['headers'])
            ->assertOk()
            ->assertJsonPath('data.status', 'assigned');

        // Still within the window: too soon to expire.
        $this->artisan('missions:expire-stale-assignments');
        $this->assertSame('assigned', \App\Modules\Marketplace\Models\Mission::find($mission['id'])->status);

        // Backdate the assignment past the expiry window and run the sweep.
        \App\Modules\Marketplace\Models\Mission::where('id', $mission['id'])
            ->update(['assigned_at' => now()->subMinutes(\App\Modules\Marketplace\Services\MissionExpiryService::EXPIRY_MINUTES + 1)]);

        $this->artisan('missions:expire-stale-assignments');

        $fresh = \App\Modules\Marketplace\Models\Mission::find($mission['id']);
        $this->assertSame('open', $fresh->status);
        $this->assertNull($fresh->assigned_artisan_id);
        $this->assertNull($fresh->assigned_at);

        $this->assertSame('withdrawn', \App\Modules\Marketplace\Models\Quote::find($quote['id'])->status);

        // Particulier was told, and both artisans (the one who went dark and
        // the backup) were re-notified that the mission is open again.
        $this->getJson('/api/v1/notifications', $particulier['headers'])
            ->assertOk()
            ->assertJsonPath('data.0.type', 'assignment_expired');

        $this->getJson('/api/v1/notifications', $slowArtisan['headers'])
            ->assertOk()
            ->assertJsonPath('data.0.type', 'mission_posted');

        $this->getJson('/api/v1/notifications', $backupArtisan['headers'])
            ->assertOk()
            ->assertJsonPath('data.0.type', 'mission_posted');
    }

    public function test_artisan_declared_id_and_confirmed_phone_show_as_badges()
    {
        $artisan = $this->registerAndLogin('artisan');

        // Nothing declared yet.
        $this->getJson('/api/v1/profile/artisan/stats', $artisan['headers'])
            ->assertOk()
            ->assertJsonPath('data.badges', []);

        // Confirming with no phone on file is a no-op, not a crash.
        $this->postJson('/api/v1/profile/artisan/phone/confirm', [], $artisan['headers'])
            ->assertStatus(422);

        $this->putJson('/api/v1/profile/artisan', [
            'phone' => '20000000',
            'id_card_number' => '12345678',
        ], $artisan['headers'])->assertOk();

        $this->postJson('/api/v1/profile/artisan/phone/confirm', [], $artisan['headers'])->assertOk();

        $this->getJson('/api/v1/profile/artisan/stats', $artisan['headers'])
            ->assertOk()
            ->assertJsonPath('data.badges', ['id_declared', 'phone_confirmed']);

        // Changing the phone number invalidates the previous confirmation.
        $this->putJson('/api/v1/profile/artisan', ['phone' => '90000000'], $artisan['headers'])->assertOk();

        $this->getJson('/api/v1/profile/artisan/stats', $artisan['headers'])
            ->assertOk()
            ->assertJsonPath('data.badges', ['id_declared']);
    }
}
