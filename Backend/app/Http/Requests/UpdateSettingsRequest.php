<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'office_name' => ['required', 'string', 'max:255'],
            'office_address' => ['required', 'string', 'max:255'],
            'office_contact' => ['nullable', 'string', 'max:100'],
            'office_email' => ['nullable', 'email', 'max:255'],
            'system_name' => ['required', 'string', 'max:150'],
            'system_subtitle' => ['nullable', 'string', 'max:150'],
            'reference_format' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9{}\-_]+$/', function (string $attribute, mixed $value, \Closure $fail) {
                $format = (string) $value;
                $outsidePlaceholders = preg_replace('/\{(?:Y|m|d|seq)\}/', '', $format);

                if (str_contains((string) $outsidePlaceholders, '{') || str_contains((string) $outsidePlaceholders, '}')) {
                    $fail('The reference format may only use the placeholders {Y}, {m}, {d}, and {seq}.');

                    return;
                }

                foreach (['{Y}', '{m}', '{d}', '{seq}'] as $placeholder) {
                    if (! str_contains($format, $placeholder)) {
                        $fail('The reference format must include {Y}, {m}, {d}, and {seq} so reference numbers stay unique.');

                        return;
                    }
                }
            }],
            'privacy_version' => ['required', 'string', 'max:20'],
            'privacy_notice' => ['required', 'string', 'max:20000'],
            'kiosk_return_seconds' => ['required', 'integer', 'min:5', 'max:300'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'system_description' => ['nullable', 'string', 'max:2000'],
            'password_min_length' => ['required', 'integer', 'min:8', 'max:32'],
            'theme_accent' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'notifications_enabled' => ['nullable', 'boolean'],
        ];
    }
}
