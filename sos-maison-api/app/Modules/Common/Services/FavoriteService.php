<?php

namespace App\Modules\Common\Services;

use App\Modules\Common\Models\Favorite;
use App\Modules\Common\Models\User;
use Illuminate\Support\Collection;

class FavoriteService
{
    /**
     * @return array{favorited: bool}
     */
    public function toggle(User $particulier, int $artisanId): array
    {
        $existing = Favorite::where('particulier_id', $particulier->id)
            ->where('artisan_id', $artisanId)
            ->first();

        if ($existing) {
            $existing->delete();

            return ['favorited' => false];
        }

        Favorite::create(['particulier_id' => $particulier->id, 'artisan_id' => $artisanId]);

        return ['favorited' => true];
    }

    public function list(User $particulier): Collection
    {
        return Favorite::where('particulier_id', $particulier->id)
            ->with('artisan.artisanProfile.categories')
            ->latest()
            ->get()
            ->pluck('artisan');
    }

    public function isFavorited(User $particulier, int $artisanId): bool
    {
        return Favorite::where('particulier_id', $particulier->id)
            ->where('artisan_id', $artisanId)
            ->exists();
    }
}
