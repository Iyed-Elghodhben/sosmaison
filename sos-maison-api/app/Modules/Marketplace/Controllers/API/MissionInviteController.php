<?php

namespace App\Modules\Marketplace\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Services\MissionInviteService;

class MissionInviteController extends Controller
{
    public function __construct(private MissionInviteService $service)
    {
    }

    public function decline(Mission $mission)
    {
        return $this->success($this->service->decline($mission, auth('api')->user()), 'Invite declined.');
    }

    public function openToAll(Mission $mission)
    {
        return $this->success($this->service->openToAll($mission, auth('api')->user()), 'Mission opened to everyone.');
    }
}
