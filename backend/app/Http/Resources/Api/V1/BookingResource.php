<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Booking;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $tz = new DateTimeZone($this->shop_timezone_snapshot);
        $cutoffAt = $this->cancellationCutoffAtUtc();

        return [
            'booking_ref' => $this->booking_ref,
            'shop_id' => $this->shop_id,
            'chair_id' => $this->chair_id,
            'service_id' => $this->service_id,
            'service_name' => $this->service_name_snapshot,
            'duration_minutes' => $this->duration_minutes_snapshot,
            'price_minor' => $this->price_minor_snapshot,
            'deposit_minor' => $this->deposit_minor_snapshot,
            'currency_code' => $this->currency_code,
            'cancellation_cutoff_minutes_snapshot' => $this->cancellation_cutoff_minutes_snapshot,
            'policy_accepted_at' => $this->policy_accepted_at?->utc()->toIso8601ZuluString(),
            'free_cancellation_until' => $cutoffAt?->utc()->toIso8601ZuluString(),
            'local_free_cancellation_until' => $cutoffAt?->setTimezone($tz)->toIso8601String(),
            'is_within_free_cancellation' => $this->isWithinFreeCancellationWindow(),
            'can_client_reschedule' => $this->canClientReschedule(),
            'reschedule_count' => $this->reschedule_count,
            'last_rescheduled_at' => $this->last_rescheduled_at?->utc()->toIso8601ZuluString(),
            'last_rescheduled_by_role' => $this->last_rescheduled_by_role,
            'starts_at' => $this->starts_at->utc()->toIso8601ZuluString(),
            'ends_at' => $this->ends_at->utc()->toIso8601ZuluString(),
            'local_starts_at' => $this->starts_at->setTimezone($tz)->toIso8601String(),
            'local_ends_at' => $this->ends_at->setTimezone($tz)->toIso8601String(),
            'shop_timezone' => $this->shop_timezone_snapshot,
            'status' => $this->status->value,
            'deposit_status' => $this->deposit_status->value,
            'hold_expires_at' => $this->hold_expires_at?->utc()->toIso8601ZuluString(),
            'notes' => $this->notes,
            'cancelled_by_role' => $this->cancelled_by_role,
            'cancellation_reason' => $this->cancellation_reason,
            'confirmed_at' => $this->confirmed_at?->utc()->toIso8601ZuluString(),
            'completed_at' => $this->completed_at?->utc()->toIso8601ZuluString(),
            'no_show_at' => $this->no_show_at?->utc()->toIso8601ZuluString(),
            'cancelled_at' => $this->cancelled_at?->utc()->toIso8601ZuluString(),
            'expired_at' => $this->expired_at?->utc()->toIso8601ZuluString(),
            'created_at' => $this->created_at?->utc()->toIso8601ZuluString(),
        ];
    }
}
