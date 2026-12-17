<?php

namespace App\Modules\Common\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateArtisanProfileRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'id_card_number' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'fb_page' => ['nullable', 'string', 'max:255'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'pricing_preference' => ['nullable', 'in:hourly,fixed,both'],
            'intervention_radius_km' => ['nullable', 'integer', 'min:1', 'max:200'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'availability_status' => ['nullable', 'in:available,busy,offline'],
        ];
    }
}
