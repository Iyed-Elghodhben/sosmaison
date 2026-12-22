<?php

namespace App\Modules\Marketplace\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Requests\SubmitMessageRequest;
use App\Modules\Marketplace\Services\MessageService;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function __construct(private MessageService $service)
    {
    }

    public function index(Mission $mission, Request $request)
    {
        return $this->success($this->service->list($mission, auth('api')->user(), $this->artisanId($request)));
    }

    public function store(Mission $mission, SubmitMessageRequest $request)
    {
        return $this->success(
            $this->service->send($mission, auth('api')->user(), $request->validated()['body'], $this->artisanId($request)),
            'Message sent.',
            201
        );
    }

    public function markRead(Mission $mission, Request $request)
    {
        $this->service->markRead($mission, auth('api')->user(), $this->artisanId($request));

        return $this->success(null, 'Messages marked as read.');
    }

    public function callableThreads()
    {
        return $this->success($this->service->callableThreads(auth('api')->user()));
    }

    /** Which artisan's thread the particulier is looking at (ignored for artisans). */
    private function artisanId(Request $request): ?int
    {
        return $request->filled('artisan_id') ? $request->integer('artisan_id') : null;
    }
}
