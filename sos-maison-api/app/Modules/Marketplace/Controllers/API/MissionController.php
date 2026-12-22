<?php

namespace App\Modules\Marketplace\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Requests\CreateMissionRequest;
use App\Modules\Marketplace\Requests\PriceGuidanceRequest;
use App\Modules\Marketplace\Services\MissionService;

class MissionController extends Controller
{
    public function __construct(private MissionService $service)
    {
    }

    public function store(CreateMissionRequest $request)
    {
        return $this->success(
            $this->service->create(auth('api')->user(), $request->validated(), $request->file('photo')),
            'Mission created.',
            201
        );
    }

    public function mine()
    {
        return $this->success($this->service->mine(auth('api')->user()));
    }

    public function open()
    {
        return $this->success($this->service->openForArtisan(auth('api')->user()));
    }

    public function show(int $id)
    {
        return $this->success($this->service->find($id, auth('api')->user()));
    }

    public function priceGuidance(PriceGuidanceRequest $request)
    {
        $data = $request->validated();

        return $this->success($this->service->priceGuidance($data['service_category_id'], $data['pricing_type']));
    }

    public function cancel(Mission $mission)
    {
        return $this->success(
            $this->service->cancel($mission, auth('api')->user()),
            'Mission cancelled.'
        );
    }

    public function end(Mission $mission)
    {
        return $this->success(
            $this->service->end($mission, auth('api')->user()),
            'Mission ended.'
        );
    }

    public function confirmAmount(Mission $mission)
    {
        return $this->success(
            $this->service->confirmAmount($mission, auth('api')->user()),
            'Amount confirmed.'
        );
    }
}
