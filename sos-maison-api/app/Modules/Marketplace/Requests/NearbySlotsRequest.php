<?php

namespace App\Modules\Marketplace\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NearbySlotsRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
        ];
    }
}
