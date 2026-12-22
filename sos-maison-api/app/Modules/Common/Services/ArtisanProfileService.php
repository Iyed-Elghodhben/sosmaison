<?php

namespace App\Modules\Common\Services;

use App\Modules\Common\Models\ArtisanProfile;
use App\Modules\Common\Models\User;
use App\Modules\Common\Support\Geo;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Models\Quote;
use App\Modules\Marketplace\Services\NeighbourService;
use Illuminate\Support\Collection;

class ArtisanProfileService
{
    public function __construct(private NeighbourService $neighbours)
    {
    }

    public function getOwn(User $user): ArtisanProfile
    {
        return $user->artisanProfile()->with(['categories', 'portfolioProjects.items'])->firstOrFail();
    }

    public function update(User $user, array $data): ArtisanProfile
    {
        $profile = $user->artisanProfile()->firstOrFail();

        // A phone confirmation only means something for the specific number
        // that was confirmed — changing the number invalidates it.
        if (array_key_exists('phone', $data) && $data['phone'] !== $profile->phone) {
            $data['phone_verified_at'] = null;
        }

        $profile->update($data);

        return $profile->load('categories');
    }

    /**
     * Self-reported phone confirmation (Phase 1: no real OTP/SMS provider
     * wired up yet — this is a declared-correct toggle, not third-party
     * verification). Swap for a real code-based check once Twilio/SMS is
     * available without changing the call site.
     */
    public function confirmPhone(User $user): ?ArtisanProfile
    {
        $profile = $user->artisanProfile()->firstOrFail();

        if (! $profile->phone) {
            return null;
        }

        $profile->update(['phone_verified_at' => now()]);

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
     * Earnings/activity summary for the artisan's own "my stats" screen.
     */
    public function stats(User $artisan): array
    {
        $profile = $artisan->artisanProfile()->firstOrFail();

        $completedMissions = Mission::where('assigned_artisan_id', $artisan->id)
            ->whereIn('status', ['completed', 'reviewed'])
            ->get();

        $thisMonthEarned = $completedMissions
            ->filter(fn (Mission $m) => $m->updated_at?->isCurrentMonth())
            ->sum('final_amount');

        return [
            'completed_count' => $completedMissions->count(),
            'total_earned' => (float) $completedMissions->sum('final_amount'),
            'this_month_earned' => (float) $thisMonthEarned,
            'rating_avg' => (float) $profile->rating_avg,
            'rating_count' => $profile->rating_count,
            'badges' => $this->badgesFor($profile, $artisan->id),
        ];
    }

    /**
     * Badges computed from data we already track — no extra schema needed.
     * "Quick responder" needs one extra query (average time-to-quote), so
     * callers should only request it for single-artisan views (public
     * profile, own stats), never for a browse/list response.
     */
    public function badgesFor(ArtisanProfile $profile, int $artisanUserId): array
    {
        $badges = [];

        if ($profile->rating_avg >= 4.5 && $profile->rating_count >= 3) {
            $badges[] = 'top_rated';
        }

        if ($profile->id_card_number) {
            $badges[] = 'id_declared';
        }

        if ($profile->phone_verified_at) {
            $badges[] = 'phone_confirmed';
        }

        $avgMinutes = $this->averageResponseMinutes($artisanUserId);
        if ($avgMinutes !== null && $avgMinutes <= 120) {
            $badges[] = 'quick_responder';
        }

        return $badges;
    }

    /**
     * Average minutes between a mission being posted and this artisan's
     * quote on it, over their last 20 quotes. Null below 3 quotes (too
     * little signal). One query per call — fine for single-artisan views
     * (badge calc above, or a mission's own quote list), not for a browse
     * list of many artisans (see browse() below).
     */
    public function averageResponseMinutes(int $artisanUserId): ?float
    {
        $quotes = Quote::where('artisan_id', $artisanUserId)
            ->with('mission:id,created_at')
            ->limit(20)
            ->get();

        if ($quotes->count() < 3) {
            return null;
        }

        return $quotes
            ->map(fn (Quote $q) => $q->mission ? $q->mission->created_at->diffInMinutes($q->created_at) : null)
            ->filter(fn ($v) => $v !== null)
            ->avg();
    }

    /**
     * Artisans offering a given category, within radiusKm of (lat, lng),
     * nearest first. Distance computed in PHP (see Geo::distanceKm) so this
     * works identically on SQLite (dev) and MySQL (production).
     */
    public function browse(int $categoryId, float $lat, float $lng, float $radiusKm, int $viewerId): Collection
    {
        $artisans = ArtisanProfile::query()
            ->whereHas('categories', fn ($q) => $q->where('service_categories.id', $categoryId))
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->with('user')
            ->get()
            ->map(function (ArtisanProfile $profile) use ($lat, $lng) {
                $profile->distance_km = round(Geo::distanceKm($lat, $lng, $profile->lat, $profile->lng), 1);
                // Cheap-only: no per-artisan query here, this runs over a whole
                // list. "quick_responder" needs an extra query per artisan, so
                // it's only computed for single-artisan views (see badgesFor()).
                $badges = [];
                if ($profile->rating_avg >= 4.5 && $profile->rating_count >= 3) $badges[] = 'top_rated';
                if ($profile->id_card_number) $badges[] = 'id_declared';
                if ($profile->phone_verified_at) $badges[] = 'phone_confirmed';
                $profile->badges = $badges;

                return $profile;
            })
            ->filter(fn (ArtisanProfile $profile) => $profile->distance_km <= $radiusKm)
            ->sortBy('distance_km')
            ->values();

        $neighbours = $this->neighbours->counts($artisans->pluck('user_id')->all(), $lat, $lng, $viewerId);

        return $artisans->each(function (ArtisanProfile $profile) use ($neighbours) {
            $profile->neighbour_count = $neighbours[$profile->user_id] ?? 0;
        });
    }
}
