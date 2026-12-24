<?php

namespace App\Http\Requests;

use App\Models\VisitPurpose;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePersonalLogbookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'suffix' => ['nullable', 'string', 'max:20'],
            'sex' => ['required', Rule::in(['male', 'female', 'prefer_not_to_say'])],
            'age' => ['required', 'integer', 'min:0', 'max:120'],
            'contact_number' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\s-]{7,30}$/', function (string $attribute, mixed $value, \Closure $fail) {
                $digits = preg_replace('/\D+/', '', (string) $value);

                if (str_starts_with($digits, '63')) {
                    $digits = '0'.substr($digits, 2);
                }

                if (strlen($digits) > 11) {
                    $fail('The contact number is invalid. It must not exceed 11 digits.');
                } elseif (strlen($digits) < 7) {
                    $fail('The contact number is invalid. Enter at least 7 digits (for example 0917 123 4567).');
                }
            }],
            'worker_types' => ['required', 'array', 'min:1'],
            'worker_types.*' => ['string', 'distinct', Rule::in(['land_based', 'sea_based'])],
            'visit_purpose_id' => ['required', 'integer', Rule::exists('visit_purposes', 'id')->where('status', true)],
            'other_purpose' => ['nullable', 'string', 'max:255', function (string $attribute, mixed $value, \Closure $fail) {
                if ($this->visit_purpose_id && VisitPurpose::whereKey($this->visit_purpose_id)->where('purpose_name', 'Other')->exists() && blank($value)) {
                    $fail('Please specify the purpose of your visit.');
                }
            }],
            'visit_province' => ['required', 'string', 'max:120'],
            'visit_municipality' => ['required', 'string', 'max:120'],
            'visit_barangay' => ['required', 'string', 'max:120'],
            'privacy' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'privacy.accepted' => 'You must acknowledge the privacy notice to save your information.',
            'age.integer' => 'Age is invalid. Enter a valid age from 0 to 120.',
            'age.min' => 'Age is invalid. Enter a valid age from 0 to 120.',
            'age.max' => 'Age is invalid. Enter a valid age from 0 to 120.',
            'contact_number.regex' => 'The contact number is invalid. Use digits, spaces, +, -, or parentheses.',
            'worker_types.required' => 'Select at least one worker classification (Land-based or Sea-based).',
            'worker_types.min' => 'Select at least one worker classification (Land-based or Sea-based).',
        ];
    }
}
