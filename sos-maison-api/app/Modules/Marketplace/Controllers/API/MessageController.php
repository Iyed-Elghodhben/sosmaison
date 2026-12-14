<?php

namespace App\Modules\Marketplace\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Requests\SubmitMessageRequest;
use App\Modules\Marketplace\Services\MessageService;

class MessageController extends Controller
{
    public function __construct(private MessageService $service)
    {
    }

    public function index(Mission $mission)
    {
        return $this->success($this->service->list($mission, auth('api')->user()));
    }

    public function store(Mission $mission, SubmitMessageRequest $request)
    {
        return $this->success(
            $this->service->send($mission, auth('api')->user(), $request->validated()['body']),
            'Message sent.',
            201
        );
    }

    public function markRead(Mission $mission)
    {
        $this->service->markRead($mission, auth('api')->user());

        return $this->success(null, 'Messages marked as read.');
    }
}
