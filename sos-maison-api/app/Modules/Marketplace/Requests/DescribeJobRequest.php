<?php

namespace App\Modules\Marketplace\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DescribeJobRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            // Only formats Gemini reads, so narrower than a mission's own photo.
            'photo' => ['nullable', 'required_without:voice', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            // A recording without picture is still detected as video/webm or video/mp4.
            'voice' => ['nullable', 'file', 'mimetypes:audio/webm,video/webm,audio/mp4,video/mp4,audio/x-m4a,audio/ogg,application/ogg', 'max:2048'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
