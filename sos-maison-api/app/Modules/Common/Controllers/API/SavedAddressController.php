<?php

namespace App\Modules\Common\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Common\Requests\SavedAddressRequest;
use App\Modules\Common\Services\SavedAddressService;

class SavedAddressController extends Controller
{
    public function __construct(private SavedAddressService $service)
    {
    }

    public function index()
    {
        return $this->success($this->service->list(auth('api')->user()));
    }

    public function store(SavedAddressRequest $request)
    {
        return $this->success(
            $this->service->create(auth('api')->user(), $request->validated()),
            'Address saved.',
            201
        );
    }

    public function update(SavedAddressRequest $request, int $id)
    {
        return $this->success(
            $this->service->update(auth('api')->user(), $id, $request->validated()),
            'Address updated.'
        );
    }

    public function destroy(int $id)
    {
        $this->service->remove(auth('api')->user(), $id);

        return $this->success(null, 'Address removed.');
    }
}
