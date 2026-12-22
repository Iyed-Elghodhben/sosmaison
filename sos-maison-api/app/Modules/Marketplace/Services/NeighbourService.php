<?php

namespace App\Modules\Marketplace\Services;

use App\Modules\Common\Support\Geo;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Models\Review;

/**
 * "Recommended by N neighbours": how many different clients near a place
 * rated an artisan well. Only ever a number, and never a small one: a single
 * client could be recognised by whoever lives next door.
 */
class NeighbourService
{
    public const RADIUS_KM = 5;
    public const MIN_RATING = 4;
    public const MIN_CLIENTS = 2;

    /**
     * One query whatever the number of artisans, so it's safe on lists.
     *
     * @param  int[]  $artisanIds
     * @return array<int, int> artisan user id => count (missing below the minimum)
     */
    public function counts(array $artisanIds, float $lat, float $lng, int $viewerId): array
    {
        return Review::whereIn('reviews.target_id', $artisanIds)
            ->where('reviews.rating', '>=', self::MIN_RATING)
            ->where('reviews.author_id', '!=', $viewerId)
            ->join('missions', 'missions.id', '=', 'reviews.mission_id')
            ->whereColumn('missions.particulier_id', 'reviews.author_id')
            ->get(['reviews.target_id', 'reviews.author_id', 'missions.lat', 'missions.lng'])
            // Rounded to ~1 km so that searching from many places in turn
            // can't pinpoint where a client lives.
            ->filter(fn ($r) => Geo::distanceKm($lat, $lng, round($r->lat, 2), round($r->lng, 2)) <= self::RADIUS_KM)
            ->groupBy('target_id')
            ->map(fn ($reviews) => $reviews->unique('author_id')->count())
            ->filter(fn (int $count) => $count >= self::MIN_CLIENTS)
            ->all();
    }

    /** For one artisan; without a place, uses where the viewer last posted a mission. */
    public function countFor(int $artisanId, int $viewerId, ?float $lat = null, ?float $lng = null): int
    {
        if ($lat === null || $lng === null) {
            $lastMission = Mission::where('particulier_id', $viewerId)->latest('id')->first(['lat', 'lng']);

            if (! $lastMission) {
                return 0;
            }

            [$lat, $lng] = [$lastMission->lat, $lastMission->lng];
        }

        return $this->counts([$artisanId], $lat, $lng, $viewerId)[$artisanId] ?? 0;
    }
}
