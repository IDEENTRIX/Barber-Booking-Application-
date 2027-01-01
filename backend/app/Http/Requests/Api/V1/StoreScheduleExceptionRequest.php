<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ExceptionType;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreScheduleExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->role->canAccessBarberDashboard();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->user();
        $isOwner = $user !== null && $user->isShopOwner();
        $shopId = $isOwner ? $user->ownedShop?->id : null;
        $assignedChairIds = $user !== null && ! $isOwner
            ? $user->assignedChairs()->pluck('id')->all()
            : [];

        $chairRules = $isOwner
            ? [
                'nullable',
                'integer',
                Rule::exists('chairs', 'id')->where(fn ($query) => $query->where('shop_id', $shopId)->whereNull('deleted_at')),
            ]
            : [
                'required',
                'integer',
                Rule::in($assignedChairIds),
            ];

        return [
            'chair_id' => $chairRules,
            'exception_type' => ['sometimes', 'string', Rule::enum(ExceptionType::class)],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'is_closed' => ['sometimes', 'boolean'],
            'reason' => ['nullable', 'string', 'max:200'],
        ];
    }
}
