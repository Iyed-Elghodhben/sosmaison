<?php

namespace App\Modules\Common\Services;

use App\Modules\Common\Models\ParticulierProfile;
use App\Modules\Common\Models\User;
use App\Modules\Marketplace\Models\Mission;

class ParticulierProfileService
{
    public function getOwn(User $user): ParticulierProfile
    {
        return $user->particulierProfile()->firstOrFail();
    }

    public function update(User $user, array $data): ParticulierProfile
    {
        $profile = $user->particulierProfile()->firstOrFail();
        $profile->update($data);

        return $profile;
    }

    /**
     * Reliability signal for artisans deciding whether to spend time quoting
     * a new client — a low cancellation rate over enough missions to mean
     * something. Mirrors the >=3-samples guard ArtisanProfileService uses
     * for its own badges.
     */
    public function badgesFor(int $particulierUserId): array
    {
        $total = Mission::where('particulier_id', $particulierUserId)->count();

        if ($total < 3) {
            return [];
        }

        $cancelled = Mission::where('particulier_id', $particulierUserId)->where('status', 'cancelled')->count();

        return ($cancelled / $total) <= 0.2 ? ['reliable'] : [];
    }
}
