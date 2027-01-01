<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ScheduleException;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ScheduleException
 */
class ScheduleExceptionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shop_id' => $this->shop_id,
            'chair_id' => $this->chair_id,
            'exception_type' => $this->exception_type->value,
            'starts_at' => $this->starts_at->utc()->toIso8601ZuluString(),
            'ends_at' => $this->ends_at->utc()->toIso8601ZuluString(),
            'is_closed' => $this->is_closed,
            'reason' => $this->reason,
            'created_by_user_id' => $this->created_by_user_id,
        ];
    }
}
