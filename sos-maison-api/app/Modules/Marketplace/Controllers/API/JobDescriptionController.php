<?php

namespace App\Modules\Marketplace\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Marketplace\Requests\DescribeJobRequest;
use App\Modules\Marketplace\Services\JobDescriptionService;

class JobDescriptionController extends Controller
{
    public function __construct(private JobDescriptionService $service)
    {
    }

    /** Lets the app hide the feature when no AI key is configured. */
    public function show()
    {
        return $this->success(['available' => $this->service->isAvailable()]);
    }

    public function store(DescribeJobRequest $request)
    {
        return $this->success($this->service->describe(
            $request->file('photo'),
            $request->file('voice'),
            $request->validated('note'),
            $request->getPreferredLanguage(['fr', 'en', 'ar'])
        ));
    }
}
