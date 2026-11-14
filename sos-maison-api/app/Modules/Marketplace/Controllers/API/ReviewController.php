<?php

namespace App\Modules\Marketplace\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Requests\SubmitReviewRequest;
use App\Modules\Marketplace\Services\ReviewService;

class ReviewController extends Controller
{
    public function __construct(private ReviewService $service)
    {
    }

    public function store(Mission $mission, SubmitReviewRequest $request)
    {
        return $this->success(
            $this->service->submit($mission, auth('api')->user(), $request->validated()),
            'Review submitted.',
            201
        );
    }

    public function forMission(Mission $mission)
    {
        return $this->success($this->service->forMission($mission));
    }

    public function forUser(int $userId)
    {
        return $this->success($this->service->forUser($userId));
    }

    public function pending()
    {
        return $this->success($this->service->pendingFor(auth('api')->id()));
    }
}
