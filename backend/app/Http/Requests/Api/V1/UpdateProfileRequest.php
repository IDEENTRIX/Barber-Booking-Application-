<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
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
}
