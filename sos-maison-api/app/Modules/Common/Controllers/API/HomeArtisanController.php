<?php

namespace App\Modules\Common\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Common\Requests\KeepHomeArtisanRequest;
use App\Modules\Common\Services\HomeArtisanService;
use App\Modules\Marketplace\Models\Mission;

class HomeArtisanController extends Controller
{
    public function __construct(private HomeArtisanService $service)
    {
    }

    public function index()
    {
        return $this->success($this->service->list(auth('api')->user()));
    }

    public function store(KeepHomeArtisanRequest $request)
    {
        return $this->success(
            $this->service->keep(auth('api')->user(), Mission::findOrFail($request->validated()['mission_id'])),
            'Artisan kept.',
            201
        );
    }

    public function destroy(int $id)
    {
        $this->service->remove(auth('api')->user(), $id);

        return $this->success(null, 'Artisan removed.');
    }
}
