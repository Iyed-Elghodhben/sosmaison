<?php

namespace App\Modules\Common\Services;

use App\Modules\Common\Models\HomeArtisan;
use App\Modules\Common\Models\User;
use App\Modules\Marketplace\Exceptions\MissionStateException;
use App\Modules\Marketplace\Models\Mission;
use Illuminate\Support\Collection;

/**
 * "My home artisans": the one artisan a particulier keeps per trade ("my
 * plumber"), chosen from a mission that artisan actually completed for them.
 */
class HomeArtisanService
{
    public function list(User $particulier): Collection
    {
        return HomeArtisan::where('particulier_id', $particulier->id)
            ->whereHas('artisan', fn ($q) => $q->where('role', 'artisan'))
            ->with(['serviceCategory', 'artisan.artisanProfile'])
            ->latest('updated_at')
            ->get()
            ->map(fn (HomeArtisan $home) => $this->present($home));
    }

    /** Keeping an artisan replaces the previous one for the same trade. */
    public function keep(User $particulier, Mission $mission): array
    {
        if ($mission->particulier_id !== $particulier->id) {
            throw new MissionStateException('You do not own this mission.', 403);
        }

        if (! in_array($mission->status, ['completed', 'reviewed'], true)) {
            throw new MissionStateException('The mission must be completed first.');
        }

        $home = HomeArtisan::updateOrCreate(
            ['particulier_id' => $particulier->id, 'service_category_id' => $mission->service_category_id],
            ['artisan_id' => $mission->assigned_artisan_id]
        );

        return $this->present($home->load(['serviceCategory', 'artisan.artisanProfile']));
    }

    public function remove(User $particulier, int $id): void
    {
        HomeArtisan::where('particulier_id', $particulier->id)->findOrFail($id)->delete();
    }

    /** Is this mission's artisan the one its particulier kept for that trade? */
    public function isKept(Mission $mission): bool
    {
        return $mission->assigned_artisan_id !== null
            && HomeArtisan::where('particulier_id', $mission->particulier_id)
                ->where('service_category_id', $mission->service_category_id)
                ->where('artisan_id', $mission->assigned_artisan_id)
                ->exists();
    }

    /** Only what the card needs, plus where they last worked to prefill the next job. */
    private function present(HomeArtisan $home): array
    {
        $profile = $home->artisan->artisanProfile;
        $lastMission = Mission::where('particulier_id', $home->particulier_id)
            ->where('assigned_artisan_id', $home->artisan_id)
            ->latest('id')
            ->first(['address', 'lat', 'lng']);

        return [
            'id' => $home->id,
            'category' => $home->serviceCategory->only(['id', 'slug', 'name', 'icon']),
            'artisan' => [
                'id' => $home->artisan->id,
                'name' => $home->artisan->name,
                'rating_avg' => $profile?->rating_avg,
                'rating_count' => $profile?->rating_count ?? 0,
                'availability_status' => $profile?->availability_status,
            ],
            'last_location' => $lastMission?->only(['address', 'lat', 'lng']),
        ];
    }
}
