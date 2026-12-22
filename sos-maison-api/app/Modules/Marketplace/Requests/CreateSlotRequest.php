<?php

namespace App\Modules\Marketplace\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class CreateSlotRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'service_category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'starts_at' => ['required', 'date', 'before:+8 days'],
            'ends_at' => ['required', 'date', 'after:starts_at', 'after:now', function ($attribute, $value, $fail) {
                if (strtotime((string) $this->input('starts_at')) && Carbon::parse($this->input('starts_at'))->diffInHours($value) > 12) {
                    $fail('A free slot can last 12 hours at most.');
                }
            }],
            'discount_percent' => ['nullable', 'integer', 'between:0,50'],
        ];
    }
}
