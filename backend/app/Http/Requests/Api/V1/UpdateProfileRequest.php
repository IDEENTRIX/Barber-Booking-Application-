<?php

namespace App\Http\Requests\Api\V1;

use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone_e164')) {
            $this->merge([
                'phone_e164' => PhoneNumber::normalize((string) $this->input('phone_e164', '')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:120'],
            'phone_e164' => ['sometimes', 'string', 'regex:/^\+[1-9]\d{6,14}$/'],
            'preferred_timezone' => ['sometimes', 'string', 'timezone'],
            'sms_opt_in' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone_e164.regex' => PhoneNumber::validationMessage(),
        ];
    }
}
