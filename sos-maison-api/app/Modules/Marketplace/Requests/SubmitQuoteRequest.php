<?php

namespace App\Modules\Marketplace\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitQuoteRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'amount' => ['nullable', 'numeric', 'min:0'],
            'proposed_hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'message' => ['nullable', 'string'],
        ];
    }
}
