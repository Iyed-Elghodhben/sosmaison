<?php

namespace App\Modules\Common\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreQuoteTemplateRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'label' => ['required', 'string', 'max:100'],
            'message' => ['required', 'string', 'max:500'],
        ];
    }
}
