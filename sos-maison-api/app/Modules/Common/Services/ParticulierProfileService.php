<?php

namespace App\Modules\Common\Services;

use App\Modules\Common\Models\ParticulierProfile;
use App\Modules\Common\Models\User;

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
}
