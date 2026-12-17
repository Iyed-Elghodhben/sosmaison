<?php

namespace Tests\Feature;

use App\Modules\Marketplace\Models\Mission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceGuidanceTest extends TestCase
{
    use RefreshDatabase;

    private function completedFixedMission(int $categoryId, int $particulierId, float $finalAmount): Mission
    {
        return Mission::create([
            'particulier_id' => $particulierId,
            'service_category_id' => $categoryId,
            'description' => 'Test',
            'pricing_type' => 'fixed',
            'status' => 'completed',
            'lat' => 36.8,
            'lng' => 10.18,
            'final_amount' => $finalAmount,
        ]);
    }

    private function completedHourlyMission(int $categoryId, int $particulierId, float $finalAmount, float $hours): Mission
    {
        return Mission::create([
            'particulier_id' => $particulierId,
            'service_category_id' => $categoryId,
            'description' => 'Test',
            'pricing_type' => 'hourly',
            'status' => 'completed',
            'lat' => 36.8,
            'lng' => 10.18,
            'final_amount' => $finalAmount,
            'started_at' => now()->subHours($hours),
            'ended_at' => now(),
        ]);
    }

    public function test_returns_unavailable_below_the_minimum_sample_size()
    {
        $particulier = $this->registerAndLogin('particulier');
        $category = $this->seedCategory();

        $this->completedFixedMission($category->id, $particulier['user']['id'], 100);
        $this->completedFixedMission($category->id, $particulier['user']['id'], 120);

        $this->getJson("/api/v1/missions/price-guidance?service_category_id={$category->id}&pricing_type=fixed", $particulier['headers'])
            ->assertOk()
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.count', 2);
    }

    public function test_computes_fixed_price_range_from_completed_missions_only()
    {
        $particulier = $this->registerAndLogin('particulier');
        $category = $this->seedCategory();

        $this->completedFixedMission($category->id, $particulier['user']['id'], 100);
        $this->completedFixedMission($category->id, $particulier['user']['id'], 150);
        $this->completedFixedMission($category->id, $particulier['user']['id'], 200);
        // Still open: must not count towards the guidance.
        Mission::create([
            'particulier_id' => $particulier['user']['id'],
            'service_category_id' => $category->id,
            'description' => 'Test', 'pricing_type' => 'fixed', 'status' => 'open',
            'lat' => 36.8, 'lng' => 10.18, 'final_amount' => 9999,
        ]);

        $this->getJson("/api/v1/missions/price-guidance?service_category_id={$category->id}&pricing_type=fixed", $particulier['headers'])
            ->assertOk()
            ->assertJsonPath('data.available', true)
            ->assertJsonPath('data.count', 3)
            ->assertJsonPath('data.min', 100)
            ->assertJsonPath('data.max', 200)
            ->assertJsonPath('data.avg', 150);
    }

    public function test_computes_hourly_rate_range_as_paid_amount_over_hours_worked()
    {
        $particulier = $this->registerAndLogin('particulier');
        $category = $this->seedCategory();

        $this->completedHourlyMission($category->id, $particulier['user']['id'], 40, 2); // 20/h
        $this->completedHourlyMission($category->id, $particulier['user']['id'], 60, 2); // 30/h
        $this->completedHourlyMission($category->id, $particulier['user']['id'], 50, 2); // 25/h

        $this->getJson("/api/v1/missions/price-guidance?service_category_id={$category->id}&pricing_type=hourly", $particulier['headers'])
            ->assertOk()
            ->assertJsonPath('data.available', true)
            ->assertJsonPath('data.min', 20)
            ->assertJsonPath('data.max', 30)
            ->assertJsonPath('data.avg', 25);
    }

    public function test_guidance_for_a_different_pricing_type_in_the_same_category_is_independent()
    {
        $particulier = $this->registerAndLogin('particulier');
        $category = $this->seedCategory();

        $this->completedFixedMission($category->id, $particulier['user']['id'], 100);
        $this->completedFixedMission($category->id, $particulier['user']['id'], 120);
        $this->completedFixedMission($category->id, $particulier['user']['id'], 140);

        $this->getJson("/api/v1/missions/price-guidance?service_category_id={$category->id}&pricing_type=hourly", $particulier['headers'])
            ->assertOk()
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.count', 0);
    }
}
