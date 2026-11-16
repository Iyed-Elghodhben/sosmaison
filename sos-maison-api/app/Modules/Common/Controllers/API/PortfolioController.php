<?php

namespace App\Modules\Common\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Common\Requests\StorePortfolioProjectRequest;
use App\Modules\Common\Services\PortfolioService;

class PortfolioController extends Controller
{
    public function __construct(private PortfolioService $service)
    {
    }

    public function store(StorePortfolioProjectRequest $request)
    {
        $project = $this->service->addProject(
            auth('api')->user(),
            $request->file('photos'),
            $request->validated()['caption'] ?? null
        );

        return $this->success($project, 'Projet ajouté.', 201);
    }

    public function destroyProject(int $id)
    {
        $this->service->removeProject(auth('api')->user(), $id);

        return $this->success([], 'Projet supprimé.');
    }

    public function destroyItem(int $id)
    {
        $this->service->removeItem(auth('api')->user(), $id);

        return $this->success([], 'Photo supprimée.');
    }
}
