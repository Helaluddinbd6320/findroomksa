<?php

namespace App\Http\Requests;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:80'],
            'whatsapp' => ['required', 'string', 'max:30', function ($attribute, $value, $fail) {
                if (Phone::normalize($value) === null) {
                    $fail('Please enter a valid WhatsApp number (start with 05, or use + and the country code).');
                }
            }],
            'area_ids' => ['required', 'array', 'min:1', 'max:10'],
            'area_ids.*' => ['integer', Rule::exists('areas', 'id')->where('is_active', true)],
            'include_nearby' => ['nullable', 'boolean'],
            'max_budget' => ['required', 'integer', 'min:1', 'max:100000'],
            'term' => ['nullable', Rule::in(['monthly', 'six_months', 'yearly'])],
            'offer_type' => ['nullable', Rule::in(['bed_space', 'private_room', 'whole_unit'])],
            'gender' => ['required', Rule::in(['male', 'female', 'family'])],
            'people_count' => ['nullable', 'integer', 'min:1', 'max:10'],
            'country_id' => ['nullable', Rule::exists('countries', 'id')->where('is_active', true)],
            'move_in_date' => ['nullable', 'date', 'after_or_equal:today'],
            'src' => ['nullable', 'string', 'max:50'],
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator): void
{
    // whatsapp number is deliberately left out of the log
    logger()->warning('lead validation failed', [
        'errors' => $validator->errors()->toArray(),
        'input' => $this->except(['whatsapp', '_token']),
    ]);

    parent::failedValidation($validator);
}
}