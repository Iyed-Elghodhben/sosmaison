<?php

namespace Tests\Feature;

use App\Modules\Common\Models\Notification;
use App\Modules\Marketplace\Events\UrgentMissionPosted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class SosMissionTest extends TestCase
{
    use RefreshDatabase;

    private function artisanAt(int $categoryId, float $lat, float $lng, int $radius, string $availability = 'available'): array
    {
        $artisan = $this->registerAndLogin('artisan');
        $this->putJson('/api/v1/profile/artisan', [
            'lat' => $lat, 'lng' => $lng, 'intervention_radius_km' => $radius, 'availability_status' => $availability,
        ], $artisan['headers'])->assertOk();
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$categoryId]], $artisan['headers'])->assertOk();

        return $artisan;
    }

    private function postSos(array $client, int $categoryId): int
    {
        return $this->postJson('/api/v1/missions', [
            'service_category_id' => $categoryId,
            'description' => 'Fuite majeure, ça inonde',
            'pricing_type' => 'fixed',
            'budget_amount' => 150,
            'lat' => 36.8065,
            'lng' => 10.1815,
            'is_urgent' => true,
        ], $client['headers'])->assertCreated()->json('data.id');
    }

    public function test_sos_alerts_matching_artisans_even_when_unavailable_and_broadcasts()
    {
        Event::fake([UrgentMissionPosted::class]);
        $category = $this->seedCategory('plomberie');
        $client = $this->registerAndLogin('particulier');

        // Right trade, offline — a normal post would skip them, SOS must not.
        $offline = $this->artisanAt($category->id, 36.8065, 10.1815, 10, 'offline');
        // Right trade, just outside their own 10 km radius but inside the 25 km SOS radius.
        $far = $this->artisanAt($category->id, 36.95, 10.30, 10);
        // Wrong trade — never alerted.
        $electric = $this->artisanAt($this->seedCategory('electricite')->id, 36.8065, 10.1815, 10);

        $missionId = $this->postSos($client, $category->id);

        foreach ([$offline, $far] as $artisan) {
            $this->getJson('/api/v1/notifications', $artisan['headers'])
                ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.type', 'mission_sos');
        }
        $this->getJson('/api/v1/notifications', $electric['headers'])->assertOk()->assertJsonCount(0, 'data');

        Event::assertDispatched(UrgentMissionPosted::class, function ($event) use ($missionId, $offline, $far) {
            return $event->mission->id === $missionId
                && in_array($offline['user']['id'], $event->artisanUserIds, true)
                && in_array($far['user']['id'], $event->artisanUserIds, true);
        });
    }

    public function test_artisan_sees_the_urgent_flag_and_it_sorts_to_the_top()
    {
        $category = $this->seedCategory('plomberie');
        $client = $this->registerAndLogin('particulier');
        $artisan = $this->artisanAt($category->id, 36.8065, 10.1815, 15);

        // A normal mission first, then an SOS.
        $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id, 'description' => 'Robinet qui goutte',
            'pricing_type' => 'fixed', 'budget_amount' => 60, 'lat' => 36.8065, 'lng' => 10.1815,
        ], $client['headers'])->assertCreated();
        $sosId = $this->postSos($client, $category->id);

        $open = $this->getJson('/api/v1/missions/open', $artisan['headers'])->assertOk()->json('data');
        $this->assertCount(2, $open);
        $this->assertSame($sosId, $open[0]['id']);
        $this->assertTrue($open[0]['is_urgent']);
        $this->assertFalse($open[1]['is_urgent']);
    }

    public function test_a_normal_mission_is_not_urgent_and_keeps_availability_filtering()
    {
        $category = $this->seedCategory('plomberie');
        $client = $this->registerAndLogin('particulier');
        $offline = $this->artisanAt($category->id, 36.8065, 10.1815, 15, 'offline');

        $id = $this->postJson('/api/v1/missions', [
            'service_category_id' => $category->id, 'description' => 'Pas urgent',
            'pricing_type' => 'fixed', 'budget_amount' => 60, 'lat' => 36.8065, 'lng' => 10.1815,
        ], $client['headers'])->assertCreated()->json('data');

        $this->assertFalse($id['is_urgent']);
        // Offline artisan still skipped for a normal post.
        $this->assertSame(0, Notification::where('user_id', $offline['user']['id'])->count());
    }
}
