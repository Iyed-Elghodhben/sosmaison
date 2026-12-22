<?php

namespace App\Modules\Common\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Common\Requests\BrowseArtisansRequest;
use App\Modules\Common\Requests\ShowArtisanRequest;
use App\Modules\Common\Requests\UpdateArtisanCategoriesRequest;
use App\Modules\Common\Requests\UpdateArtisanProfileRequest;
use App\Modules\Common\Services\ArtisanProfileService;
use App\Modules\Common\Services\FavoriteService;
use App\Modules\Marketplace\Services\MissionService;
use App\Modules\Marketplace\Services\NeighbourService;
use App\Modules\Marketplace\Services\SlotService;

class ArtisanProfileController extends Controller
{
    public function __construct(private ArtisanProfileService $service)
    {
    }

    public function show()
    {
        return $this->success($this->service->getOwn(auth('api')->user())->makeVisible('id_card_number'));
    }

    public function update(UpdateArtisanProfileRequest $request)
    {
        return $this->success(
            $this->service->update(auth('api')->user(), $request->validated())->makeVisible('id_card_number'),
            'Profile updated.'
        );
    }

    public function confirmPhone()
    {
        $profile = $this->service->confirmPhone(auth('api')->user());

        if (! $profile) {
            return $this->error('Add a phone number before confirming it.');
        }

        return $this->success($profile->makeVisible('id_card_number'), 'Phone confirmed.');
    }

    public function categories()
    {
        return $this->success($this->service->getOwn(auth('api')->user())->categories);
    }

    public function setCategories(UpdateArtisanCategoriesRequest $request)
    {
        return $this->success(
            $this->service->setCategories(auth('api')->user(), $request->validated()['category_ids'])->makeVisible('id_card_number'),
            'Categories updated.'
        );
    }

    public function showPublic(
        int $id,
        ShowArtisanRequest $request,
        MissionService $missions,
        FavoriteService $favorites,
        NeighbourService $neighbours,
        SlotService $slots
    ) {
        $near = $request->validated();
        $user = auth('api')->user();
        $artisan = $this->service->getPublic($id);

        return $this->success([
            'user' => $artisan,
            'completed_missions' => $missions->completedByArtisan($id),
            'is_favorited' => $user->isParticulier() ? $favorites->isFavorited($user, $id) : false,
            'badges' => $artisan->artisanProfile ? $this->service->badgesFor($artisan->artisanProfile, $id) : [],
            'neighbour_count' => $neighbours->countFor($id, $user->id, $near['lat'] ?? null, $near['lng'] ?? null),
            'slots' => $slots->forArtisan($id),
        ]);
    }

    public function stats()
    {
        return $this->success($this->service->stats(auth('api')->user()));
    }

    public function browse(BrowseArtisansRequest $request)
    {
        $data = $request->validated();

        return $this->success($this->service->browse(
            $data['category_id'],
            $data['lat'],
            $data['lng'],
            $data['radius_km'] ?? 20,
            auth('api')->id()
        ));
    }
}
