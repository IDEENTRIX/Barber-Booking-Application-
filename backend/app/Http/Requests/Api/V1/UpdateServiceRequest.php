<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isShopOwner();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:1000'],
            'duration_minutes' => ['sometimes', 'integer', 'min:5', 'max:480'],
            'price_minor' => ['sometimes', 'integer', 'min:0'],
            'deposit_minor' => ['sometimes', 'integer', 'min:0'],
            'currency_code' => ['sometimes', 'string', 'size:3', 'alpha'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:10000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $routeService = $this->route('service');
            $existing = $routeService instanceof Service ? $routeService : null;

            $price = $this->has('price_minor')
                ? (int) $this->input('price_minor')
                : ($existing->price_minor ?? 0);
            $deposit = $this->has('deposit_minor')
                ? (int) $this->input('deposit_minor')
                : ($existing->deposit_minor ?? 0);

            if ($deposit > $price) {
                $validator->errors()->add('deposit_minor', 'The deposit amount cannot exceed the service price.');
            }

            $shop = $this->user()?->ownedShop;
            $currency = $this->input('currency_code');

            if ($shop !== null && is_string($currency) && strtoupper($currency) !== $shop->currency_code) {
                $validator->errors()->add('currency_code', 'Service currency must match the shop currency.');
            }
        });
    }
}
