<?php

namespace App\Services;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Jobs\SendBookingNotificationJob;
use App\Models\Booking;
use App\Models\NotificationLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class BookingNotificationService
{
    public function scheduleBookingConfirmed(Booking $booking): void
    {
        $booking->loadMissing(['shop.owner', 'chair.barber', 'client']);
        $now = CarbonImmutable::now('UTC');
        $startsAt = CarbonImmutable::instance($booking->starts_at)->utc();
        $barberRecipient = $booking->chair->barber ?? $booking->shop->owner;

        // Immediate client confirmation + barber alert
        $this->enqueueBothChannels($booking, $booking->client, NotificationType::BookingConfirmedClient, $now, $now);
        $this->enqueueBothChannels($booking, $barberRecipient, NotificationType::NewBookingBarber, $now, $now);

        // Day-before (24h) and 2-hour reminders (skipped if send time already passed)
        $this->enqueueBothChannels(
            $booking,
            $booking->client,
            NotificationType::Reminder24hClient,
            $startsAt->subHours(24),
            $now,
        );

        $this->enqueueBothChannels(
            $booking,
            $booking->client,
            NotificationType::Reminder2hClient,
            $startsAt->subHours(2),
            $now,
        );
    }

    public function scheduleBookingCancelled(Booking $booking): void
    {
        $booking->loadMissing(['shop.owner', 'chair.barber', 'client']);
        $now = CarbonImmutable::now('UTC');
        $barberRecipient = $booking->chair->barber ?? $booking->shop->owner;

        $this->enqueueBothChannels($booking, $booking->client, NotificationType::BookingCancelledClient, $now, $now);
        $this->enqueueBothChannels($booking, $barberRecipient, NotificationType::CancelledBookingBarber, $now, $now);
    }

    public function scheduleBookingRescheduled(Booking $booking): void
    {
        $booking->loadMissing(['shop.owner', 'chair.barber', 'client']);
        $now = CarbonImmutable::now('UTC');
        $startsAt = CarbonImmutable::instance($booking->starts_at)->utc();
        $barberRecipient = $booking->chair->barber ?? $booking->shop->owner;

        // Notify both sides immediately at the new schedule version
        $this->enqueueBothChannels($booking, $booking->client, NotificationType::BookingRescheduledClient, $now, $now);
        $this->enqueueBothChannels($booking, $barberRecipient, NotificationType::RescheduledBookingBarber, $now, $now);

        // Schedule fresh reminders anchored to the new appointment time
        $this->enqueueBothChannels(
            $booking,
            $booking->client,
            NotificationType::Reminder24hClient,
            $startsAt->subHours(24),
            $now,
        );

        $this->enqueueBothChannels(
            $booking,
            $booking->client,
            NotificationType::Reminder2hClient,
            $startsAt->subHours(2),
            $now,
        );
    }

    public function scheduleBookingNoShow(Booking $booking): void
    {
        $booking->loadMissing(['shop.owner', 'chair.barber', 'client']);
        $now = CarbonImmutable::now('UTC');

        $this->enqueueBothChannels($booking, $booking->client, NotificationType::BookingNoShowClient, $now, $now);
    }

    public function scheduleNoShowReversed(Booking $booking): void
    {
        $booking->loadMissing(['shop.owner', 'chair.barber', 'client']);
        $now = CarbonImmutable::now('UTC');

        $this->enqueueBothChannels($booking, $booking->client, NotificationType::NoShowReversedClient, $now, $now);
    }

    private function enqueueBothChannels(
        Booking $booking,
        ?User $recipient,
        NotificationType $type,
        CarbonImmutable $scheduledFor,
        CarbonImmutable $now,
    ): void {
        $version = (int) $booking->reschedule_count;

        foreach ([NotificationChannel::Email, NotificationChannel::Sms] as $channel) {
            if (! $type->isBarberRecipient()) {
                if ($channel === NotificationChannel::Email) {
                    $email = $recipient !== null ? $recipient->email : $booking->client_email_snapshot;
                    if ($email === null || trim($email) === '') {
                        continue;
                    }
                } else {
                    $phone = $recipient !== null ? ($recipient->phone_e164 ?? $booking->client_phone_snapshot) : $booking->client_phone_snapshot;
                    if (! $booking->sms_consent_given || $phone === null || trim($phone) === '') {
                        continue;
                    }
                }
            }

            $isPastDue = $type->isReminder() && $scheduledFor->lte($now);
            $destination = $this->maskDestination($booking, $recipient, $type, $channel);

            try {
                // Nested transaction creates a SAVEPOINT on PostgreSQL so a unique violation
                // does not abort the enclosing transaction.
                $log = DB::transaction(fn (): NotificationLog => NotificationLog::query()->create([
                    'booking_id' => $booking->id,
                    'recipient_user_id' => $recipient?->id,
                    'notification_type' => $type,
                    'channel' => $channel,
                    'schedule_version' => $version,
                    'destination_masked' => $destination,
                    'scheduled_for' => $scheduledFor,
                    'status' => $isPastDue ? NotificationStatus::SkippedPastDue : NotificationStatus::Queued,
                ]));
            } catch (UniqueConstraintViolationException) {
                // Already scheduled/sent for this booking + type + channel + schedule version
                continue;
            }

            if ($isPastDue) {
                continue;
            }

            $job = SendBookingNotificationJob::dispatch($log->id)->afterCommit();

            if ($scheduledFor->gt($now)) {
                $job->delay($scheduledFor);
            }
        }
    }

    private function maskDestination(
        Booking $booking,
        ?User $recipient,
        NotificationType $type,
        NotificationChannel $channel,
    ): ?string {
        if ($channel === NotificationChannel::Email) {
            $email = $type->isBarberRecipient()
                ? $recipient?->email
                : ($recipient !== null ? $recipient->email : $booking->client_email_snapshot);

            if ($email === null || ! str_contains($email, '@')) {
                return null;
            }

            [$local, $domain] = explode('@', $email, 2);

            return substr($local, 0, 2).'***@'.$domain;
        }

        $phone = $type->isBarberRecipient()
            ? $recipient?->phone_e164
            : ($recipient !== null ? ($recipient->phone_e164 ?? $booking->client_phone_snapshot) : $booking->client_phone_snapshot);

        if ($phone === null || strlen($phone) < 4) {
            return null;
        }

        return str_repeat('*', max(0, strlen($phone) - 4)).substr($phone, -4);
    }
}
