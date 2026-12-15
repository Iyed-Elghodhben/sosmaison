<?php

namespace App\Modules\Common\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Common\Services\FavoriteService;

class FavoriteController extends Controller
{
    public function __construct(private FavoriteService $service)
    {
    }

    public function index()
    {
        return $this->success($this->service->list(auth('api')->user()));
    }

    public function toggle(int $artisanId)
    {
        return $this->success($this->service->toggle(auth('api')->user(), $artisanId));
    }
}
