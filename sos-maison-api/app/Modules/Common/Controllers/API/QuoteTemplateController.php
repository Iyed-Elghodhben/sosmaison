<?php

namespace App\Modules\Common\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Common\Requests\StoreQuoteTemplateRequest;
use App\Modules\Common\Services\QuoteTemplateService;

class QuoteTemplateController extends Controller
{
    public function __construct(private QuoteTemplateService $service)
    {
    }

    public function index()
    {
        return $this->success($this->service->list(auth('api')->user()));
    }

    public function store(StoreQuoteTemplateRequest $request)
    {
        return $this->success(
            $this->service->create(auth('api')->user(), $request->validated()),
            'Template saved.',
            201
        );
    }

    public function destroy(int $id)
    {
        $this->service->delete(auth('api')->user(), $id);

        return $this->success([], 'Template deleted.');
    }
}
