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
            'contact_number' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\s-]{7,30}$/'],
            'visit_purpose_id' => ['required', 'integer', Rule::exists('visit_purposes', 'id')->where('status', true)],
            'other_purpose' => ['nullable', 'string', 'max:255', function (string $attribute, mixed $value, \Closure $fail) {
                if ($this->visit_purpose_id && VisitPurpose::whereKey($this->visit_purpose_id)->where('purpose_name', 'Other')->exists() && blank($value)) {
                    $fail('Please specify the purpose of your visit.');
                }
            }],
            'visit_province' => ['required', 'string', 'max:120'],
            'visit_municipality' => ['required', 'string', 'max:120'],
            'visit_barangay' => ['required', 'string', 'max:120'],
            'visit_date' => ['required', 'date', 'before_or_equal:today'],
            'privacy' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'privacy.accepted' => 'You must acknowledge the privacy notice to save your information.',
            'contact_number.regex' => 'Enter a valid contact number (for example 0917 123 4567).',
            'visit_date.before_or_equal' => 'The visit date cannot be in the future.',
        ];
    }
}
