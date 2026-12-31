<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ShopHour;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ShopHour
 */
class ShopHourResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'day_of_week' => $this->day_of_week,
            'open_time' => $this->open_time !== null ? substr($this->open_time, 0, 5) : null,
            'close_time' => $this->close_time !== null ? substr($this->close_time, 0, 5) : null,
            'is_closed' => $this->is_closed,
        ];
    }
}
