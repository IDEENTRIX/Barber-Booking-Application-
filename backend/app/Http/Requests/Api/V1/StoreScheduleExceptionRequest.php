<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreScheduleExceptionRequest extends FormRequest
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
            'chair_id' => [
                'nullable',
                'integer',
                Rule::exists('chairs', 'id')->where(fn ($query) => $query->where('shop_id', $shopId)->whereNull('deleted_at')),
            ],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'is_closed' => ['sometimes', 'boolean'],
            'reason' => ['nullable', 'string', 'max:200'],
        ];
    }
}
