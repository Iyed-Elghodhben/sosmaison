<?php

namespace App\Modules\Marketplace\Controllers\API;

use App\Http\Controllers\Controller;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Models\Quote;
use App\Modules\Marketplace\Requests\SubmitQuoteRequest;
use App\Modules\Marketplace\Services\QuoteService;

class QuoteController extends Controller
{
    public function __construct(private QuoteService $service)
    {
    }

    public function store(Mission $mission, SubmitQuoteRequest $request)
    {
        return $this->success(
            $this->service->submit($mission, auth('api')->user(), $request->validated()),
            'Quote submitted.',
            201
        );
    }

    public function mine()
    {
        return $this->success($this->service->mine(auth('api')->user()));
    }

    public function withdraw(Quote $quote)
    {
        return $this->success(
            $this->service->withdraw($quote, auth('api')->user()),
            'Quote withdrawn.'
        );
    }

    public function accept(Mission $mission, Quote $quote)
    {
        return $this->success(
            $this->service->accept($mission, $quote, auth('api')->user()),
            'Quote accepted, artisan notified.'
        );
    }
}
