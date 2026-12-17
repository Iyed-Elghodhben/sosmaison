<?php

namespace App\Modules\Marketplace\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PriceGuidanceRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'service_category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'pricing_type' => ['required', 'in:hourly,fixed'],
        ];
    }
}
