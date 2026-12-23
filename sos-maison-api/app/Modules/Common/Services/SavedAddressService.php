<?php

namespace App\Modules\Common\Services;

use App\Modules\Common\Models\SavedAddress;
use App\Modules\Common\Models\User;
use App\Modules\Marketplace\Exceptions\MissionStateException;
use Illuminate\Support\Collection;

/**
 * Addresses a particulier saves once ("Maison", "Travail"…) so they can pick
 * one when posting a mission instead of re-entering a location every time.
 */
class SavedAddressService
{
    public const MAX_PER_USER = 10;

    public function list(User $particulier): Collection
    {
        return SavedAddress::where('particulier_id', $particulier->id)
            ->latest('id')
            ->get();
    }

    public function create(User $particulier, array $data): SavedAddress
    {
        if (SavedAddress::where('particulier_id', $particulier->id)->count() >= self::MAX_PER_USER) {
            throw new MissionStateException('You have reached the maximum number of saved addresses.');
        }

        return SavedAddress::create($data + ['particulier_id' => $particulier->id]);
    }

    public function update(User $particulier, int $id, array $data): SavedAddress
    {
        $address = $this->own($particulier, $id);
        $address->update($data);

        return $address;
    }

    public function remove(User $particulier, int $id): void
    {
        $this->own($particulier, $id)->delete();
    }

    private function own(User $particulier, int $id): SavedAddress
    {
        return SavedAddress::where('particulier_id', $particulier->id)->findOrFail($id);
    }
}
