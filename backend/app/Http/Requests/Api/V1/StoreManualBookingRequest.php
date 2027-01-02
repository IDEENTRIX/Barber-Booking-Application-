<?php

namespace App\Http\Requests\Api\V1;

use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class StoreManualBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isShopOwner() || $user->isBarber());
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('client_phone')) {
            $this->merge([
                'client_phone' => PhoneNumber::normalize((string) $this->input('client_phone')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'chair_id' => ['required', 'integer'],
            'service_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date'],
            'client_name' => ['required', 'string', 'max:120'],
            'client_phone' => ['nullable', 'string', 'regex:/^\+[1-9]\d{6,14}$/'],
            'client_email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'sms_consent_given' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_phone.regex' => PhoneNumber::validationMessage(),
        ];
    }
}
