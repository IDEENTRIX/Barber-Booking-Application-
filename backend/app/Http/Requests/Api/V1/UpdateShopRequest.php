<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShopRequest extends FormRequest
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
        $shopId = $this->user()?->ownedShop?->id;

        return [
            'name' => ['sometimes', 'string', 'max:150'],
            'slug' => [
                'sometimes',
                'string',
                'max:160',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('shops', 'slug')->ignore($shopId),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'address_line1' => ['sometimes', 'string', 'max:200'],
            'address_line2' => ['nullable', 'string', 'max:200'],
            'city' => ['sometimes', 'string', 'max:120'],
            'region' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['sometimes', 'string', 'max:32'],
            'country_code' => ['sometimes', 'string', 'size:2', 'alpha'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'timezone' => ['sometimes', 'string', 'timezone'],
            'currency_code' => ['sometimes', 'string', 'size:3', 'alpha'],
            'free_cancellation_cutoff_minutes' => ['nullable', 'integer', 'min:0', 'max:10080'],
            'buffer_minutes' => ['sometimes', 'integer', 'min:0', 'max:120'],
            'min_notice_minutes' => ['sometimes', 'integer', 'min:0', 'max:10080'],
            'max_advance_days' => ['sometimes', 'integer', 'min:1', 'max:365'],
            'no_show_grace_minutes' => ['sometimes', 'integer', 'min:0', 'max:120'],
            'is_published' => ['sometimes', 'boolean'],
            'specialty_ids' => ['sometimes', 'array'],
            'specialty_ids.*' => ['integer', Rule::exists('specialties', 'id')],
        ];
    }
}
