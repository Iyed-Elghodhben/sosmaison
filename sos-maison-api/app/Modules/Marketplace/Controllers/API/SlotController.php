<?php

namespace App\Modules\Marketplace\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Marketplace\Requests\CreateSlotRequest;
use App\Modules\Marketplace\Requests\NearbySlotsRequest;
use App\Modules\Marketplace\Services\SlotService;

class SlotController extends Controller
{
    public function __construct(private SlotService $service)
    {
    }

    public function mine()
    {
        return $this->success($this->service->forArtisan(auth('api')->id()));
    }

    public function store(CreateSlotRequest $request)
    {
        return $this->success($this->service->create(auth('api')->user(), $request->validated()), 'Slot published.', 201);
    }

    public function destroy(int $id)
    {
        $this->service->cancel(auth('api')->user(), $id);

        return $this->success(null, 'Slot removed.');
    }

    public function nearby(NearbySlotsRequest $request)
    {
        $data = $request->validated();

        return $this->success($this->service->nearby(auth('api')->user(), $data['lat'] ?? null, $data['lng'] ?? null));
    }
}
