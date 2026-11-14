<?php

namespace App\Modules\Marketplace\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Requests\SubmitAmountRequest;
use App\Modules\Marketplace\Services\MissionAssignmentService;

class MissionAssignmentController extends Controller
{
    public function __construct(private MissionAssignmentService $service)
    {
    }

    public function accept(Mission $mission)
    {
        return $this->success(
            $this->service->accept($mission, auth('api')->user()),
            'Mission accepted.'
        );
    }

    public function decline(Mission $mission)
    {
        return $this->success(
            $this->service->decline($mission, auth('api')->user()),
            'Mission declined.'
        );
    }

    public function start(Mission $mission)
    {
        return $this->success(
            $this->service->start($mission, auth('api')->user()),
            'Timer started.'
        );
    }

    public function submitAmount(Mission $mission, SubmitAmountRequest $request)
    {
        return $this->success(
            $this->service->submitAmount($mission, auth('api')->user(), $request->validated()['amount']),
            'Amount submitted.'
        );
    }
}
