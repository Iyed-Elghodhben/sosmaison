<?php

namespace Tests\Feature;

use App\Modules\Common\Models\Notification;
use App\Modules\Common\Models\ServiceCategory;
use App\Modules\Marketplace\Models\ArtisanSlot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArtisanSlotTest extends TestCase
{
    use RefreshDatabase;

    private const NEAR = '?lat=36.8&lng=10.18';

    private ServiceCategory $category;
    private array $artisan;
    private array $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = $this->seedCategory('plomberie');
        $this->client = $this->registerAndLogin('particulier');
        $this->artisan = $this->registerAndLogin('artisan');
        $this->putJson('/api/v1/profile/artisan', ['lat' => 36.8, 'lng' => 10.18, 'intervention_radius_km' => 15], $this->artisan['headers'])->assertOk();
        $this->putJson('/api/v1/profile/artisan/categories', ['category_ids' => [$this->category->id]], $this->artisan['headers'])->assertOk();
    }

    private function postSlot(array $overrides = [])
    {
        return $this->postJson('/api/v1/slots', array_merge([
            'service_category_id' => $this->category->id,
            'starts_at' => now()->addHours(2)->toIso8601String(),
            'ends_at' => now()->addHours(5)->toIso8601String(),
            'discount_percent' => 15,
        ], $overrides), $this->artisan['headers']);
    }

    private function nearbyCount(string $query = self::NEAR): int
    {
        return count($this->getJson('/api/v1/slots/nearby'.$query, $this->client['headers'])->assertOk()->json('data.slots'));
    }

    private function contact(int $slotId)
    {
        // The wrong category is ignored: the slot decides.
        return $this->postJson('/api/v1/missions', [
            'service_category_id' => $this->seedCategory('jardinage'.uniqid())->id, 'description' => 'Fuite',
            'pricing_type' => 'fixed', 'budget_amount' => 80, 'lat' => 36.8, 'lng' => 10.18, 'artisan_slot_id' => $slotId,
        ], $this->client['headers']);
    }

    public function test_slot_is_shown_to_nearby_clients_and_on_the_profile()
    {
        $this->postSlot()->assertCreated();

        $this->getJson('/api/v1/slots/nearby'.self::NEAR, $this->client['headers'])->assertOk()
            ->assertJsonPath('data.slots.0.discount_percent', 15)
            ->assertJsonPath('data.slots.0.artisan.id', $this->artisan['user']['id'])
            ->assertJsonPath('data.slots.0.category.slug', 'plomberie');
        $this->assertSame(0, $this->nearbyCount('?lat=35.82&lng=10.63'));
        $this->getJson('/api/v1/slots/nearby', $this->client['headers'])->assertJsonPath('data.location', null);
        $this->getJson('/api/v1/artisans/'.$this->artisan['user']['id'], $this->client['headers'])->assertJsonCount(1, 'data.slots');
    }

    public function test_times_are_stored_correctly_whatever_the_offset()
    {
        $start = now()->addHours(3)->startOfMinute();
        $id = $this->postSlot([
            'starts_at' => $start->copy()->setTimezone('+01:00')->toIso8601String(),
            'ends_at' => $start->copy()->addHour()->setTimezone('+01:00')->toIso8601String(),
        ])->assertCreated()->json('data.id');

        $this->assertTrue(ArtisanSlot::find($id)->starts_at->equalTo($start));
    }

    public function test_only_followers_are_notified()
    {
        $follower = $this->registerAndLogin('particulier');
        $this->postJson('/api/v1/favorites/'.$this->artisan['user']['id'].'/toggle', [], $follower['headers'])->assertOk();
        $this->postSlot()->assertCreated();

        $this->assertSame([$follower['user']['id']], Notification::where('type', 'artisan_slot')->pluck('user_id')->all());
    }

    public function test_invalid_overlapping_and_too_many_slots_are_refused()
    {
        $this->postSlot(['ends_at' => now()->addHour()->toIso8601String()])->assertStatus(422);
        $this->postSlot(['ends_at' => now()->addHours(20)->toIso8601String()])->assertStatus(422);
        $this->postSlot(['starts_at' => now()->subHours(5)->toIso8601String(), 'ends_at' => now()->subHour()->toIso8601String()])->assertStatus(422);
        $this->postSlot(['starts_at' => 'nonsense'])->assertStatus(422);
        $this->postSlot(['discount_percent' => 80])->assertStatus(422);
        $this->postSlot(['service_category_id' => $this->seedCategory('autre')->id])->assertStatus(409);

        $this->postSlot()->assertCreated();
        $this->postSlot(['starts_at' => now()->addHours(4)->toIso8601String(), 'ends_at' => now()->addHours(6)->toIso8601String()])->assertStatus(409);

        foreach (range(1, 4) as $day) {
            $this->postSlot(['starts_at' => now()->addDays($day)->toIso8601String(), 'ends_at' => now()->addDays($day)->addHour()->toIso8601String()])->assertCreated();
        }
        $this->postSlot(['starts_at' => now()->addDays(6)->toIso8601String(), 'ends_at' => now()->addDays(6)->addHour()->toIso8601String()])->assertStatus(409);
    }

    public function test_contacting_from_a_slot_reserves_the_mission_and_booking_it_hides_the_slot()
    {
        $slotId = $this->postSlot()->json('data.id');
        $missionId = $this->contact($slotId)->assertCreated()->json('data.id');

        $this->getJson("/api/v1/missions/{$missionId}", $this->client['headers'])
            ->assertJsonPath('data.is_reserved', true)
            ->assertJsonPath('data.invited_artisan_id', $this->artisan['user']['id'])
            ->assertJsonPath('data.service_category_id', $this->category->id)
            ->assertJsonPath('data.slot.discount_percent', 15);

        // Asking isn't booking: others can still ask until one is chosen.
        $this->assertSame(1, $this->nearbyCount());
        $quoteId = $this->postJson("/api/v1/missions/{$missionId}/quotes", ['amount' => 60], $this->artisan['headers'])->json('data.id');
        $this->postJson("/api/v1/missions/{$missionId}/quotes/{$quoteId}/accept", [], $this->client['headers'])->assertOk();
        $this->assertSame(0, $this->nearbyCount());
        $this->contact($slotId)->assertStatus(409);

        $this->postJson("/api/v1/missions/{$missionId}/assignment/decline", [], $this->artisan['headers'])->assertOk();
        $this->assertSame(1, $this->nearbyCount());
    }

    public function test_past_and_removed_slots_are_not_offered()
    {
        $slotId = $this->postSlot()->json('data.id');
        $this->deleteJson("/api/v1/slots/{$slotId}", [], $this->registerAndLogin('artisan')['headers'])->assertNotFound();
        $this->deleteJson("/api/v1/slots/{$slotId}", [], $this->artisan['headers'])->assertOk();
        $this->assertSame(0, $this->nearbyCount());
        $this->contact($slotId)->assertStatus(409);

        $this->postSlot()->assertCreated();
        $this->travel(6)->hours();
        $this->client = $this->registerAndLogin('particulier');
        $this->assertSame(0, $this->nearbyCount());
    }
}
