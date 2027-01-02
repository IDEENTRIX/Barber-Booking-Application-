<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\BookingStatus;
use App\Enums\TransferStatus;
use App\Models\Booking;
use App\Models\StripeTransfer;
use DateTimeZone;
use Illuminate\Http\Request;

/**
 * Barber/owner projection exposing internal buffer and no-show review fields.
 * Clients receive BookingResource without blocked_ends_at or buffer metadata.
 *
 * @mixin Booking
 */
class BarberBookingResource extends BookingResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $tz = new DateTimeZone($this->shop_timezone_snapshot);
        $base = parent::toArray($request);
        $transfers = $this->relationLoaded('transfers') ? $this->transfers : $this->transfers()->get();
        /** @var StripeTransfer|null $noShowTransfer */
        $noShowTransfer = $transfers->first(fn (StripeTransfer $t): bool => $t->reason === 'no_show');
        $transferSettled = $noShowTransfer !== null
            && in_array($noShowTransfer->status, [TransferStatus::Succeeded, TransferStatus::Reversed], true);

        return array_merge($base, [
            'source' => $this->source,
            'client_name' => $this->client_name_snapshot,
            'client_email' => $this->client_email_snapshot,
            'client_phone' => $this->client_phone_snapshot,
            'sms_consent_given' => $this->sms_consent_given,
            'buffer_minutes_snapshot' => $this->buffer_minutes_snapshot,
            'blocked_ends_at' => $this->blocked_ends_at->utc()->toIso8601ZuluString(),
            'local_blocked_ends_at' => $this->blocked_ends_at->setTimezone($tz)->toIso8601String(),
            'no_show_eligible_at' => $this->noShowEligibleAtUtc()->toIso8601ZuluString(),
            'no_show_transfer_due_at' => $this->no_show_transfer_due_at?->utc()->toIso8601ZuluString(),
            'no_show_transfer_status' => $noShowTransfer?->status->value,
            'can_undo_no_show' => $this->status === BookingStatus::NoShow && ! $transferSettled,
        ]);
    }
}
