<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Chair;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Chair
 */
class ChairResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shop_id' => $this->shop_id,
            'barber_user_id' => $this->barber_user_id,
            'display_name' => $this->display_name,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ];
    }
}
