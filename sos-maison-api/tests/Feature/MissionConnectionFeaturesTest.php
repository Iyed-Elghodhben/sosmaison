<?php

namespace Tests\Feature;

use App\Modules\Common\Models\Notification;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Models\Quote;
use App\Modules\Marketplace\Services\MissionStallService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MissionConnectionFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function createMissionDirect(int $particulierId, int $categoryId, string $status = 'open'): Mission
    {
        return Mission::create([
            'particulier_id' => $particulierId,
            'service_category_id' => $categoryId,
            'description' => 'Test mission',
            'pricing_type' => 'fixed',
            'budget_amount' => 100,
            'lat' => 36.8065,
            'lng' => 10.1815,
            'status' => $status,
        ]);
    }

    public function test_particulier_with_low_cancellation_rate_gets_reliable_badge()
    {
        $category = $this->seedCategory('plomberie');
        $particulier = $this->registerAndLogin('particulier');
        $particulierId = $particulier['user']['id'];

        $this->createMissionDirect($particulierId, $category->id, 'completed');
        $this->createMissionDirect($particulierId, $category->id, 'completed');
        $this->createMissionDirect($particulierId, $category->id, 'completed');
        $mission = $this->createMissionDirect($particulierId, $category->id, 'open');

        $this->getJson("/api/v1/missions/{$mission->id}", $particulier['headers'])
            ->assertOk()
            ->assertJsonPath('data.particulier_badges', ['reliable']);
    }

    public function test_particulier_with_high_cancellation_rate_does_not_get_reliable_badge()
    {
        $category = $this->seedCategory('plomberie');
        $particulier = $this->registerAndLogin('particulier');
        $particulierId = $particulier['user']['id'];

        $this->createMissionDirect($particulierId, $category->id, 'cancelled');
        $this->createMissionDirect($particulierId, $category->id, 'cancelled');
        $this->createMissionDirect($particulierId, $category->id, 'completed');
        $mission = $this->createMissionDirect($particulierId, $category->id, 'open');

        $this->getJson("/api/v1/missions/{$mission->id}", $particulier['headers'])
            ->assertOk()
            ->assertJsonPath('data.particulier_badges', []);
    }

    public function test_particulier_below_sample_threshold_gets_no_badge_either_way()
    {
        $category = $this->seedCategory('plomberie');
        $particulier = $this->registerAndLogin('particulier');
        $particulierId = $particulier['user']['id'];

        $mission = $this->createMissionDirect($particulierId, $category->id, 'open');

        $this->getJson("/api/v1/missions/{$mission->id}", $particulier['headers'])
            ->assertOk()
            ->assertJsonPath('data.particulier_badges', []);
    }

    public function test_stalled_mission_with_pending_quotes_is_nudged_once()
    {
        $category = $this->seedCategory('plomberie');
        $particulier = $this->registerAndLogin('particulier');
        $mission = $this->createMissionDirect($particulier['user']['id'], $category->id, 'open');

        Quote::create([
            'mission_id' => $mission->id,
            'artisan_id' => $this->registerAndLogin('artisan')['user']['id'],
            'amount' => 100,
            'status' => 'pending',
        ]);

        // Too fresh: not stalled yet.
        $this->artisan('missions:nudge-stalled-quotes');
        $this->assertSame(0, Notification::where('type', 'quotes_waiting')->count());

        $mission->forceFill(['created_at' => now()->subHours(MissionStallService::STALL_HOURS + 1)])->save();

        $this->artisan('missions:nudge-stalled-quotes');
        $this->assertSame(1, Notification::where('type', 'quotes_waiting')->count());
        $this->assertNotNull($mission->fresh()->stall_nudged_at);

        // A second sweep must not re-notify the same mission.
        $this->artisan('missions:nudge-stalled-quotes');
        $this->assertSame(1, Notification::where('type', 'quotes_waiting')->count());
    }

    public function test_direct_invite_notifies_only_the_invited_artisan_not_the_broadcast_set()
    {
        $category = $this->seedCategory('plomberie');
        $particulier = $this->registerAndLogin('particulier');
        $invited = $this->registerAndLogin('artisan');
        $matching = $this->registerAndLogin('artisan');

        foreach ([$invited, $matching] as $artisan) {
            $this->putJson('/api/v1/profile/artisan', [
                'lat' => 36.8065, 'lng' => 10.1815, 'intervention_radius_km' => 15,
            ], $artisan['headers'])->assertOk();
            $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$category->id]], $artisan['headers'])->assertOk();
        }

        $mission = $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id,
            'description' => 'Peinture salon',
            'pricing_type' => 'fixed',
            'budget_amount' => 200,
            'lat' => 36.8065,
            'lng' => 10.1815,
            'invited_artisan_id' => $invited['user']['id'],
        ], $particulier['headers'])->assertCreated()->json('data');

        $this->assertSame($invited['user']['id'], $mission['invited_artisan_id']);

        $this->getJson('/api/v1/notifications', $invited['headers'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'mission_invited');

        $this->getJson('/api/v1/notifications', $matching['headers'])->assertOk()->assertJsonCount(0, 'data');

        // Reserved for the invited artisan at first (release: HomeArtisanTest).
        $this->getJson('/api/v1/missions/open', $invited['headers'])->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/missions/open', $matching['headers'])->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_mission_without_invited_artisan_still_broadcasts_as_before()
    {
        $category = $this->seedCategory('plomberie');
        $particulier = $this->registerAndLogin('particulier');
        $matching = $this->registerAndLogin('artisan');

        $this->putJson('/api/v1/profile/artisan', [
            'lat' => 36.8065, 'lng' => 10.1815, 'intervention_radius_km' => 15,
        ], $matching['headers'])->assertOk();
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$category->id]], $matching['headers'])->assertOk();

        $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id,
            'description' => 'Peinture salon',
            'pricing_type' => 'fixed',
            'budget_amount' => 200,
            'lat' => 36.8065,
            'lng' => 10.1815,
        ], $particulier['headers'])->assertCreated();

        $this->getJson('/api/v1/notifications', $matching['headers'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'mission_posted');
    }
}
