<?php

namespace App\Modules\Common\Services;

use App\Modules\Common\Models\ArtisanProfile;
use App\Modules\Common\Models\User;

class ArtisanProfileService
{
    public function getOwn(User $user): ArtisanProfile
    {
        return $user->artisanProfile()->with('categories')->firstOrFail();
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
            ->with('artisanProfile.categories')
            ->findOrFail($artisanUserId);
    }
}
