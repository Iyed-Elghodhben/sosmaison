<?php

namespace App\Modules\Common\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Common\Requests\UpdateArtisanCategoriesRequest;
use App\Modules\Common\Requests\UpdateArtisanProfileRequest;
use App\Modules\Common\Services\ArtisanProfileService;

class ArtisanProfileController extends Controller
{
    public function __construct(private ArtisanProfileService $service)
    {
    }

    public function show()
    {
        return $this->success($this->service->getOwn(auth('api')->user()));
    }

    public function update(UpdateArtisanProfileRequest $request)
    {
        return $this->success(
            $this->service->update(auth('api')->user(), $request->validated()),
            'Profile updated.'
        );
    }

    public function categories()
    {
        return $this->success($this->service->getOwn(auth('api')->user())->categories);
    }

    public function setCategories(UpdateArtisanCategoriesRequest $request)
    {
        return $this->success(
            $this->service->setCategories(auth('api')->user(), $request->validated()['category_ids']),
            'Categories updated.'
        );
    }

    public function showPublic(int $id)
    {
        return $this->success($this->service->getPublic($id));
    }
}
