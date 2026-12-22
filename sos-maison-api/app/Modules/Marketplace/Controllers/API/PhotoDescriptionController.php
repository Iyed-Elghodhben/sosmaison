<?php

namespace App\Modules\Marketplace\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Marketplace\Requests\DescribePhotoRequest;
use App\Modules\Marketplace\Services\PhotoDescriptionService;

class PhotoDescriptionController extends Controller
{
    public function __construct(private PhotoDescriptionService $service)
    {
    }

    /** Lets the app hide the button when no AI key is configured. */
    public function show()
    {
        return $this->success(['available' => $this->service->isAvailable()]);
    }

    public function store(DescribePhotoRequest $request)
    {
        return $this->success($this->service->describe(
            $request->file('photo'),
            $request->validated('note'),
            $request->getPreferredLanguage(['fr', 'en', 'ar'])
        ));
    }
}
