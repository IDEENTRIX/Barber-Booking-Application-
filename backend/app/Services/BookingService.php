<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\NotificationStatus;
use App\Exceptions\CancellationCutoffPassedException;
use App\Exceptions\InvalidBookingTransitionException;
use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\BookingReschedule;
use App\Models\Chair;
use App\Models\NotificationLog;
use App\Models\Service;
use App\Models\Shop;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(
        private readonly BookingStateMachine $stateMachine,
        private readonly AvailabilityService $availability,
    ) {}

    public function createHold(
        User $client,
        Shop $shop,
        Chair $chair,
        Service $service,
        CarbonImmutable $startsAtUtc,
        ?string $notes = null,
    ): Booking {
        if (! $shop->is_published || ! $chair->is_active || ! $service->is_active) {
            throw new SlotUnavailableException('This shop, chair, or service is not currently available.');
        }

        if ($chair->shop_id !== $shop->id || $service->shop_id !== $shop->id) {
            throw new SlotUnavailableException('Selected chair or service does not belong to this shop.');
        }

        $startsAtUtc = $startsAtUtc->utc();
        $endsAtUtc = $startsAtUtc->addMinutes($service->duration_minutes);

        if ($startsAtUtc->lte(CarbonImmutable::now('UTC'))) {
            throw new SlotUnavailableException('Cannot book a time slot in the past.');
        }

        $maxAdvanceDays = max(1, (int) config('barberflow.max_advance_days', 60));
        if ($startsAtUtc->gt(CarbonImmutable::now('UTC')->addDays($maxAdvanceDays))) {
            throw new SlotUnavailableException('Selected slot is beyond the advance booking window.');
        }

        if (! $this->availability->isSlotWithinSchedule($shop, $chair, $startsAtUtc, $endsAtUtc)) {
            throw new SlotUnavailableException('Selected slot is outside shop hours or blocked.');
        }

        $holdTtl = max(1, (int) config('barberflow.hold_ttl_minutes', 10));

        try {
            return DB::transaction(function () use ($client, $shop, $chair, $service, $startsAtUtc, $endsAtUtc, $notes, $holdTtl): Booking {
                if ($this->hasActiveOverlap($chair->id, $startsAtUtc, $endsAtUtc)) {
                    throw new SlotUnavailableException('Selected time slot is no longer available.');
                }

                $now = CarbonImmutable::now('UTC');

                $booking = new Booking;
                $booking->booking_ref = $this->generateBookingRef();
                $booking->shop_id = $shop->id;
                $booking->chair_id = $chair->id;
                $booking->client_user_id = $client->id;
                $booking->service_id = $service->id;
                $booking->service_name_snapshot = $service->name;
                $booking->duration_minutes_snapshot = $service->duration_minutes;
                $booking->price_minor_snapshot = $service->price_minor;
                $booking->deposit_minor_snapshot = $service->deposit_minor;
                $booking->currency_code = $service->currency_code;
                $booking->cancellation_cutoff_minutes_snapshot = $shop->free_cancellation_cutoff_minutes;
                $booking->policy_accepted_at = $now;
                $booking->starts_at = $startsAtUtc;
                $booking->ends_at = $endsAtUtc;
                $booking->shop_timezone_snapshot = $shop->timezone;
                $booking->status = BookingStatus::PendingPayment;
                $booking->deposit_status = $service->deposit_minor > 0 ? DepositStatus::Pending : DepositStatus::None;
                $booking->hold_expires_at = $now->addMinutes($holdTtl);
                $booking->client_name_snapshot = $client->name;
                $booking->client_email_snapshot = $client->email;
                $booking->client_phone_snapshot = $client->phone_e164;
                $booking->notes = $notes;
                $booking->save();

                $booking->statusHistory()->create([
                    'from_status' => null,
                    'to_status' => BookingStatus::PendingPayment->value,
                    'actor_user_id' => $client->id,
                    'actor_type' => $client->role->value,
                    'reason' => 'Slot hold created',
                    'metadata' => null,
                    'created_at' => $now,
                ]);

                return $booking;
            });
        } catch (QueryException $e) {
            if ($this->isExclusionViolation($e)) {
                throw new SlotUnavailableException('Selected time slot is no longer available.', 0, $e);
            }

            throw $e;
        }
    }

    /**
     * Marks a booking as booked after verified payment succeeds.
     * If the hold expired first, rebooks the slot when still free; otherwise flags conflict for full refund.
     *
     * @return array{booking: Booking, outcome: string}
     */
    public function confirmFromPayment(Booking $booking): array
    {
        if (in_array($booking->status, [BookingStatus::Booked, BookingStatus::Confirmed, BookingStatus::Completed, BookingStatus::NoShow], true)) {
            return ['booking' => $booking, 'outcome' => 'already_confirmed'];
        }

        if ($booking->status === BookingStatus::PendingPayment) {
            $booking->deposit_status = $booking->deposit_minor_snapshot > 0 ? DepositStatus::Paid : DepositStatus::None;
            $updated = $this->stateMachine->transition(
                $booking,
                BookingStatus::Booked,
                'stripe_webhook',
                null,
                'Deposit payment succeeded',
            );

            return ['booking' => $updated, 'outcome' => 'booked'];
        }

        if ($booking->status === BookingStatus::Expired) {
            try {
                return DB::transaction(function () use ($booking): array {
                    $startsAt = CarbonImmutable::instance($booking->starts_at)->utc();
                    $endsAt = CarbonImmutable::instance($booking->ends_at)->utc();

                    if ($this->hasActiveOverlap($booking->chair_id, $startsAt, $endsAt, $booking->id)) {
                        $booking->deposit_status = DepositStatus::RefundPending;
                        $booking->save();

                        return ['booking' => $booking, 'outcome' => 'conflict_refund_required'];
                    }

                    $booking->deposit_status = $booking->deposit_minor_snapshot > 0 ? DepositStatus::Paid : DepositStatus::None;
                    $updated = $this->stateMachine->transition(
                        $booking,
                        BookingStatus::Booked,
                        'stripe_webhook',
                        null,
                        'Late payment succeeded; slot still free and rebooked',
                    );

                    return ['booking' => $updated, 'outcome' => 'rebooked'];
                });
            } catch (QueryException $e) {
                if ($this->isExclusionViolation($e)) {
                    $booking->deposit_status = DepositStatus::RefundPending;
                    $booking->save();

                    return ['booking' => $booking, 'outcome' => 'conflict_refund_required'];
                }

                throw $e;
            }
        }

        return ['booking' => $booking, 'outcome' => 'refund_required'];
    }

    /**
     * Moves a paid active booking to a new open slot in a single DB transaction.
     * Carries the deposit and original cancellation policy snapshot over with no second charge.
     */
    public function reschedule(
        Booking $booking,
        Chair $newChair,
        CarbonImmutable $newStartsAtUtc,
        User $actor,
        bool $enforceCutoff,
        ?string $reason = null,
    ): Booking {
        $newStartsAtUtc = $newStartsAtUtc->utc();
        $now = CarbonImmutable::now('UTC');

        if ($newStartsAtUtc->lte($now)) {
            throw new SlotUnavailableException('Cannot reschedule to a time slot in the past.');
        }

        $maxAdvanceDays = max(1, (int) config('barberflow.max_advance_days', 60));
        if ($newStartsAtUtc->gt($now->addDays($maxAdvanceDays))) {
            throw new SlotUnavailableException('Selected slot is beyond the advance booking window.');
        }

        try {
            return DB::transaction(function () use ($booking, $newChair, $newStartsAtUtc, $actor, $enforceCutoff, $reason, $now): Booking {
                /** @var Booking $locked */
                $locked = Booking::query()
                    ->with('shop')
                    ->whereKey($booking->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! in_array($locked->status, [BookingStatus::Booked, BookingStatus::Confirmed], true)) {
                    throw new InvalidBookingTransitionException(
                        "Only booked or confirmed appointments can be rescheduled (current status: {$locked->status->value}).",
                    );
                }

                if ($enforceCutoff && ! $locked->isWithinFreeCancellationWindow($now)) {
                    throw new CancellationCutoffPassedException(
                        'The free cancellation and reschedule cut-off window has passed for this appointment.',
                    );
                }

                if (! $newChair->is_active || $newChair->shop_id !== $locked->shop_id) {
                    throw new SlotUnavailableException('Selected chair is not available at this shop.');
                }

                $newEndsAtUtc = $newStartsAtUtc->addMinutes($locked->duration_minutes_snapshot);

                if (! $this->availability->isSlotWithinSchedule($locked->shop, $newChair, $newStartsAtUtc, $newEndsAtUtc)) {
                    throw new SlotUnavailableException('Selected slot is outside shop hours or blocked by time off.');
                }

                if (
                    $locked->chair_id === $newChair->id
                    && $locked->starts_at->utc()->equalTo($newStartsAtUtc)
                ) {
                    throw new SlotUnavailableException('Please choose a different time or chair to reschedule.');
                }

                if ($this->hasActiveOverlap($newChair->id, $newStartsAtUtc, $newEndsAtUtc, $locked->id)) {
                    throw new SlotUnavailableException('Selected time slot is no longer available.');
                }

                $fromChairId = $locked->chair_id;
                $fromStartsAt = CarbonImmutable::instance($locked->starts_at)->utc();
                $fromEndsAt = CarbonImmutable::instance($locked->ends_at)->utc();
                $newVersion = $locked->reschedule_count + 1;

                $locked->chair_id = $newChair->id;
                $locked->starts_at = $newStartsAtUtc;
                $locked->ends_at = $newEndsAtUtc;
                $locked->reschedule_count = $newVersion;
                $locked->last_rescheduled_at = $now;
                $locked->last_rescheduled_by_role = $actor->role->value;
                $locked->save();

                BookingReschedule::query()->create([
                    'booking_id' => $locked->id,
                    'schedule_version' => $newVersion,
                    'from_chair_id' => $fromChairId,
                    'to_chair_id' => $newChair->id,
                    'from_starts_at' => $fromStartsAt,
                    'from_ends_at' => $fromEndsAt,
                    'to_starts_at' => $newStartsAtUtc,
                    'to_ends_at' => $newEndsAtUtc,
                    'actor_user_id' => $actor->id,
                    'actor_type' => $actor->role->value,
                    'reason' => $reason,
                    'created_at' => $now,
                ]);

                // Invalidate any queued reminders from earlier schedule versions inside the same transaction
                NotificationLog::query()
                    ->where('booking_id', $locked->id)
                    ->where('status', NotificationStatus::Queued->value)
                    ->where('schedule_version', '<', $newVersion)
                    ->update(['status' => NotificationStatus::SkippedStaleSchedule->value]);

                return $locked;
            });
        } catch (QueryException $e) {
            if ($this->isExclusionViolation($e)) {
                throw new SlotUnavailableException('Selected time slot is no longer available.', 0, $e);
            }

            throw $e;
        }
    }

    public function expireStaleHolds(): int
    {
        $now = CarbonImmutable::now('UTC');
        $expiredCount = 0;

        Booking::query()
            ->where('status', BookingStatus::PendingPayment->value)
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', $now)
            ->orderBy('id')
            ->chunkById(100, function ($bookings) use (&$expiredCount): void {
                foreach ($bookings as $booking) {
                    $this->stateMachine->transition(
                        $booking,
                        BookingStatus::Expired,
                        'system',
                        null,
                        'Payment hold expired',
                    );
                    $expiredCount++;
                }
            });

        return $expiredCount;
    }

    private function hasActiveOverlap(int $chairId, CarbonImmutable $start, CarbonImmutable $end, ?int $ignoreId = null): bool
    {
        return Booking::query()
            ->where('chair_id', $chairId)
            ->whereIn('status', BookingStatus::activeValues())
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists();
    }

    private function isExclusionViolation(QueryException $exception): bool
    {
        return $exception->getCode() === '23P01'
            || str_contains($exception->getMessage(), 'bookings_no_chair_overlap');
    }

    private function generateBookingRef(): string
    {
        do {
            $ref = 'BK-'.strtoupper(Str::random(10));
        } while (Booking::query()->where('booking_ref', $ref)->exists());

        return $ref;
    }
}
