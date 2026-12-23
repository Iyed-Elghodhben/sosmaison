<?php

namespace App\Modules\Marketplace\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateMissionRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'service_category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'description' => ['required', 'string'],
            'pricing_type' => ['required', 'in:hourly,fixed'],
            'is_urgent' => ['nullable', 'boolean'],
            'budget_hours' => ['nullable', 'numeric', 'min:0'],
            'budget_amount' => ['nullable', 'numeric', 'min:0'],
            'address' => ['nullable', 'string', 'max:255'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'photo' => ['nullable', 'image', 'max:5120'],
            'invited_artisan_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'artisan')],
            'artisan_slot_id' => ['nullable', 'integer'],
        ];
    }
}
