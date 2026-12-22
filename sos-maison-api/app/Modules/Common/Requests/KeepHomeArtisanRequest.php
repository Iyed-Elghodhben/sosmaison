<?php

namespace App\Modules\Common\Requests;

use Illuminate\Foundation\Http\FormRequest;

class KeepHomeArtisanRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'mission_id' => ['required', 'integer', 'exists:missions,id'],
        ];
    }
}
