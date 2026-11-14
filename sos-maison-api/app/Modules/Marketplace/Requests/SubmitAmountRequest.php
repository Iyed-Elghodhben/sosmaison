<?php

namespace App\Modules\Marketplace\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitAmountRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'amount' => ['required', 'numeric', 'min:0'],
        ];
    }
}
