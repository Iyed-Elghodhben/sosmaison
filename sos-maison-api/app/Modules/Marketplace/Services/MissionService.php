<?php

namespace App\Modules\Marketplace\Services;

use App\Modules\Common\Models\User;
use App\Modules\Marketplace\Exceptions\MissionStateException;
use App\Modules\Marketplace\Models\Mission;
use Illuminate\Support\Collection;

class MissionService
{
    public function create(User $particulier, array $data): Mission
    {
        return Mission::create($data + ['particulier_id' => $particulier->id]);
    }

    public function mine(User $particulier): Collection
    {
        return Mission::where('particulier_id', $particulier->id)
            ->with(['serviceCategory', 'quotes.artisan', 'assignedArtisan'])
            ->latest()
            ->get();
    }

    public function find(int $id): Mission
    {
        return Mission::with(['serviceCategory', 'quotes.artisan', 'assignedArtisan', 'particulier'])->findOrFail($id);
    }

    /**
     * Open missions matching the artisan's own categories and intervention radius.
     * Distance is computed in PHP (haversine) rather than raw SQL trig functions
     * so this works identically on SQLite (dev) and MySQL (production).
     */
    public function openForArtisan(User $artisan): Collection
    {
        $profile = $artisan->artisanProfile()->with('categories')->firstOrFail();
        $categoryIds = $profile->categories->pluck('id');

        if ($categoryIds->isEmpty() || $profile->lat === null || $profile->lng === null) {
            return collect();
        }

        return Mission::where('status', 'open')
            ->whereIn('service_category_id', $categoryIds)
            ->with('serviceCategory')
            ->get()
            ->filter(function (Mission $mission) use ($profile) {
                return $this->distanceKm($profile->lat, $profile->lng, $mission->lat, $mission->lng)
                    <= $profile->intervention_radius_km;
            })
            ->values();
    }

    public function cancel(Mission $mission, User $particulier): Mission
    {
        $this->assertOwner($mission, $particulier);

        if ($mission->status !== 'open') {
            throw new MissionStateException('Only an open mission can be cancelled.');
        }

        $mission->update(['status' => 'cancelled']);

        return $mission;
    }

    public function end(Mission $mission, User $particulier): Mission
    {
        $this->assertOwner($mission, $particulier);

        if ($mission->isHourly()) {
            if ($mission->status !== 'in_progress') {
                throw new MissionStateException('Mission must be in progress to end.');
            }

            $endedAt = now();
            $hours = $mission->started_at->diffInSeconds($endedAt) / 3600;
            $hourlyRate = $mission->assignedArtisan->artisanProfile->hourly_rate ?? 0;

            $mission->update([
                'ended_at' => $endedAt,
                'final_amount' => round($hours * $hourlyRate, 2),
                'status' => 'completed',
            ]);
        } else {
            if ($mission->status !== 'accepted') {
                throw new MissionStateException('Mission must be accepted to end.');
            }

            $mission->update(['ended_at' => now(), 'status' => 'pending_completion']);
        }

        return $mission;
    }

    public function confirmAmount(Mission $mission, User $particulier): Mission
    {
        $this->assertOwner($mission, $particulier);

        if ($mission->isHourly() || $mission->status !== 'pending_completion' || $mission->final_amount_proposed === null) {
            throw new MissionStateException('No proposed amount is awaiting confirmation.');
        }

        $mission->update([
            'final_amount' => $mission->final_amount_proposed,
            'status' => 'completed',
        ]);

        return $mission;
    }

    private function assertOwner(Mission $mission, User $particulier): void
    {
        if ($mission->particulier_id !== $particulier->id) {
            throw new MissionStateException('You do not own this mission.', 403);
        }
    }

    private function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadiusKm * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
