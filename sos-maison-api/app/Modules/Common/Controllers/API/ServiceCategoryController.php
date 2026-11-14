<?php

namespace App\Modules\Common\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Common\Services\ServiceCategoryService;

class ServiceCategoryController extends Controller
{
    public function __construct(private ServiceCategoryService $service)
    {
    }

    public function index()
    {
        return $this->success($this->service->listActive());
    }
}
