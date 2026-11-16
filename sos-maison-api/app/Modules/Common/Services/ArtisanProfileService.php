<?php

namespace App\Modules\Common\Services;

use App\Modules\Common\Models\ArtisanProfile;
use App\Modules\Common\Models\User;
use App\Modules\Common\Support\Geo;
use Illuminate\Support\Collection;

class ArtisanProfileService
{
    public function getOwn(User $user): ArtisanProfile
    {
        return $user->artisanProfile()->with(['categories', 'portfolioProjects.items'])->firstOrFail();
    }

    public function update(User $user, array $data): ArtisanProfile
    {
        $profile = $user->artisanProfile()->firstOrFail();
        $profile->update($data);

        return $profile->load('categories');
    }

    public function setCategories(User $user, array $categoryIds): ArtisanProfile
    {
        $profile = $user->artisanProfile()->firstOrFail();
        $profile->categories()->sync($categoryIds);

        return $profile->load('categories');
    }

    public function getPublic(int $artisanUserId): User
    {
        return User::where('role', 'artisan')
            ->with(['artisanProfile.categories', 'artisanProfile.portfolioProjects.items'])
            ->findOrFail($artisanUserId);
    }

    /**
     * Artisans offering a given category, within radiusKm of (lat, lng),
     * nearest first. Distance computed in PHP (see Geo::distanceKm) so this
     * works identically on SQLite (dev) and MySQL (production).
     */
    public function browse(int $categoryId, float $lat, float $lng, float $radiusKm): Collection
    {
        return ArtisanProfile::query()
            ->whereHas('categories', fn ($q) => $q->where('service_categories.id', $categoryId))
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->with('user')
            ->get()
            ->map(function (ArtisanProfile $profile) use ($lat, $lng) {
                $profile->distance_km = round(Geo::distanceKm($lat, $lng, $profile->lat, $profile->lng), 1);

                return $profile;
            })
            ->filter(fn (ArtisanProfile $profile) => $profile->distance_km <= $radiusKm)
            ->sortBy('distance_km')
            ->values();
    }
}
