<?php

namespace App\Modules\Common\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Common\Requests\UpdateParticulierProfileRequest;
use App\Modules\Common\Services\ParticulierProfileService;

class ParticulierProfileController extends Controller
{
    public function __construct(private ParticulierProfileService $service)
    {
    }

    public function show()
    {
        return $this->success($this->service->getOwn(auth('api')->user()));
    }

    public function update(UpdateParticulierProfileRequest $request)
    {
        return $this->success(
            $this->service->update(auth('api')->user(), $request->validated()),
            'Profile updated.'
        );
    }
}
