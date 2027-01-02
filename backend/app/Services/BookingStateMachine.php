<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingTransitionException;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BookingStateMachine
{
    /**
     * Single source of truth for allowed booking status transitions.
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED_TRANSITIONS = [
        'pending_payment' => ['booked', 'expired', 'cancelled'],
        'expired' => ['booked'],
        'booked' => ['confirmed', 'completed', 'no_show', 'cancelled'],
        'confirmed' => ['completed', 'no_show', 'cancelled'],
        'completed' => [],
        'no_show' => ['booked', 'confirmed'],
        'cancelled' => [],
    ];

    public function canTransition(BookingStatus $from, BookingStatus $to): bool
    {
        return in_array($to->value, self::ALLOWED_TRANSITIONS[$from->value], true);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function transition(
        Booking $booking,
        BookingStatus $to,
        string $actorType,
        ?User $actor = null,
        ?string $reason = null,
        array $metadata = [],
    ): Booking {
        $from = $booking->status;

        if (! $this->canTransition($from, $to)) {
            throw new InvalidBookingTransitionException(
                "Invalid booking transition from {$from->value} to {$to->value}."
            );
        }

        return DB::transaction(function () use ($booking, $from, $to, $actorType, $actor, $reason, $metadata): Booking {
            $now = now('UTC')->toImmutable();
            $booking->status = $to;

            if ($from === BookingStatus::PendingPayment && $to !== BookingStatus::PendingPayment) {
                $booking->hold_expires_at = null;
            }

            match ($to) {
                BookingStatus::Confirmed => $booking->confirmed_at = $now,
                BookingStatus::Completed => $booking->completed_at = $now,
                BookingStatus::NoShow => $booking->no_show_at = $now,
                BookingStatus::Cancelled => (function () use ($booking, $actorType, $reason, $now): void {
                    $booking->cancelled_at = $now;
                    $booking->cancelled_by_role = $actorType;
                    $booking->cancellation_reason = $reason;
                })(),
                BookingStatus::Expired => $booking->expired_at = $now,
                default => null,
            };

            $booking->save();

            $booking->statusHistory()->create([
                'from_status' => $from->value,
                'to_status' => $to->value,
                'actor_user_id' => $actor?->id,
                'actor_type' => $actorType,
                'reason' => $reason,
                'metadata' => $metadata !== [] ? $metadata : null,
                'created_at' => $now,
            ]);

            return $booking;
        });
    }
}
