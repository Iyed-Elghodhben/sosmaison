<?php

namespace App\Modules\Common\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Common\Requests\StorePortfolioItemRequest;
use App\Modules\Common\Services\PortfolioService;

class PortfolioController extends Controller
{
    public function __construct(private PortfolioService $service)
    {
    }

    public function store(StorePortfolioItemRequest $request)
    {
        $item = $this->service->add(
            auth('api')->user(),
            $request->file('photo'),
            $request->validated()['caption'] ?? null
        );

        return $this->success($item, 'Photo ajoutée.', 201);
    }

    public function destroy(int $id)
    {
        $this->service->remove(auth('api')->user(), $id);

        return $this->success([], 'Photo supprimée.');
    }
}
