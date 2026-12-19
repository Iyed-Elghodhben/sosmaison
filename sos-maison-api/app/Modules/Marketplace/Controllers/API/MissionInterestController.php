<?php

namespace App\Modules\Marketplace\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Services\MissionInterestService;

class MissionInterestController extends Controller
{
    public function __construct(private MissionInterestService $service)
    {
    }

    public function store(Mission $mission)
    {
        return $this->success(
            $this->service->expressInterest($mission, auth('api')->user()),
            'Interest sent, chat unlocked.'
        );
    }
}
