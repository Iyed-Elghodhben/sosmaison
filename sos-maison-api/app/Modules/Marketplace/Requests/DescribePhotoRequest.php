<?php

namespace App\Modules\Marketplace\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DescribePhotoRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            // The formats Claude reads, narrower than a mission's own photo.
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
