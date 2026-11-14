<?php

namespace App\Modules\Common\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Common\Services\NotificationService;

class NotificationController extends Controller
{
    public function __construct(private NotificationService $service)
    {
    }

    public function index()
    {
        return $this->success($this->service->listForUser(auth('api')->id()));
    }

    public function markRead(int $id)
    {
        $this->service->markRead(auth('api')->id(), $id);

        return $this->success([], 'Marked as read.');
    }
}
