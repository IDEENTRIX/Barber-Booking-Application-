<?php

namespace App\Jobs;

use App\Contracts\SmsSenderInterface;
use App\Enums\BookingStatus;
use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Mail\BookingNotificationMail;
use App\Models\Booking;
use App\Models\NotificationLog;
use App\Models\SmsOptOut;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeZone;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendBookingNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    public function __construct(
        public readonly int $notificationLogId,
    ) {}

    public function failed(Throwable $exception): void
    {
        NotificationLog::query()
            ->whereKey($this->notificationLogId)
            ->where('status', '!=', NotificationStatus::Sent->value)
            ->update([
                'status' => NotificationStatus::Failed->value,
                'error_message' => substr($exception->getMessage(), 0, 500),
            ]);
    }

    public function handle(SmsSenderInterface $smsSender): void
    {
        /** @var NotificationLog|null $log */
        $log = NotificationLog::query()
            ->with(['booking.shop.owner', 'booking.chair.barber', 'booking.client'])
            ->find($this->notificationLogId);

        if ($log === null || $log->status === NotificationStatus::Sent) {
            return;
        }

        // Skip duplicate terminal statuses cleanly
        if (in_array($log->status, [
            NotificationStatus::SkippedStatusChanged,
            NotificationStatus::SkippedPastDue,
            NotificationStatus::SkippedOptedOut,
            NotificationStatus::SkippedStaleSchedule,
        ], true)) {
            return;
        }

        $booking = $log->booking;
        $type = $log->notification_type;
        $now = CarbonImmutable::now('UTC');

        // 0. Never send reminders or reschedule notices from an older schedule version
        if (
            ($type->isReminder() || $type === NotificationType::BookingRescheduledClient || $type === NotificationType::RescheduledBookingBarber)
            && $log->schedule_version !== $booking->reschedule_count
        ) {
            $log->status = NotificationStatus::SkippedStaleSchedule;
            $log->save();

            return;
        }

        // 1. Recheck booking status right before sending
        if ($type->requiresActiveBooking() && ! in_array($booking->status, [BookingStatus::Booked, BookingStatus::Confirmed], true)) {
            $log->status = NotificationStatus::SkippedStatusChanged;
            $log->save();

            return;
        }

        if ($type === NotificationType::BookingCancelledClient || $type === NotificationType::CancelledBookingBarber) {
            if ($booking->status !== BookingStatus::Cancelled) {
                $log->status = NotificationStatus::SkippedStatusChanged;
                $log->save();

                return;
            }
        } elseif ($type === NotificationType::BookingNoShowClient) {
            if ($booking->status !== BookingStatus::NoShow) {
                $log->status = NotificationStatus::SkippedStatusChanged;
                $log->save();

                return;
            }
        }

        // 2. Skip reminders if the appointment start time has already passed
        if ($type->isReminder() && $now->gte($booking->starts_at)) {
            $log->status = NotificationStatus::SkippedPastDue;
            $log->save();

            return;
        }

        $recipient = $log->recipient_user_id !== null
            ? User::query()->find($log->recipient_user_id)
            : $this->resolveRecipient($booking, $type->isBarberRecipient());

        try {
            if ($log->channel === NotificationChannel::Email) {
                $email = $type->isBarberRecipient()
                    ? $recipient?->email
                    : ($recipient !== null ? $recipient->email : $booking->client_email_snapshot);

                if ($email === null || $email === '') {
                    $log->status = NotificationStatus::Failed;
                    $log->error_message = 'Missing email destination.';
                    $log->save();

                    return;
                }

                Mail::to($email)->send(new BookingNotificationMail($booking, $type));
                $log->status = NotificationStatus::Sent;
                $log->sent_at = $now;
                $log->save();

                return;
            }

            // SMS channel: check user opt-in, booking consent, & phone-level opt-out list right before sending
            $phone = $type->isBarberRecipient()
                ? $recipient?->phone_e164
                : ($recipient !== null ? ($recipient->phone_e164 ?? $booking->client_phone_snapshot) : $booking->client_phone_snapshot);

            if ($phone === null || $phone === '') {
                $log->status = NotificationStatus::Failed;
                $log->error_message = 'Missing phone destination.';
                $log->save();

                return;
            }

            if (! $type->isBarberRecipient() && ! $booking->sms_consent_given) {
                $log->status = NotificationStatus::SkippedOptedOut;
                $log->save();

                return;
            }

            if ($this->isSmsOptedOut($recipient, $phone)) {
                $log->status = NotificationStatus::SkippedOptedOut;
                $log->save();

                return;
            }

            $messageId = $smsSender->send($phone, $this->buildSmsBody($booking, $log));

            $log->status = NotificationStatus::Sent;
            $log->sent_at = $now;
            $log->provider_message_id = $messageId !== '' ? $messageId : null;
            $log->save();
        } catch (Throwable $e) {
            $log->status = NotificationStatus::Failed;
            $log->error_message = substr($e->getMessage(), 0, 500);
            $log->save();

            throw $e;
        }
    }

    private function resolveRecipient(Booking $booking, bool $isBarber): ?User
    {
        if (! $isBarber) {
            return $booking->client;
        }

        return $booking->chair->barber ?? $booking->shop->owner;
    }

    private function isSmsOptedOut(?User $recipient, string $phoneE164): bool
    {
        if ($recipient !== null && ! $recipient->sms_opt_in) {
            return true;
        }

        /** @var SmsOptOut|null $optOut */
        $optOut = SmsOptOut::query()->where('phone_e164', $phoneE164)->first();

        return $optOut !== null && $optOut->isOptedOut();
    }

    private function buildSmsBody(Booking $booking, NotificationLog $log): string
    {
        $tz = new DateTimeZone($booking->shop_timezone_snapshot);
        $when = $booking->starts_at->setTimezone($tz)->format('M j g:i A');
        $shop = $booking->shop->name;

        return match ($log->notification_type) {
            NotificationType::BookingConfirmedClient => "Confirmed at {$shop}: {$booking->service_name_snapshot} on {$when}. Ref {$booking->booking_ref}. Reply STOP to opt out.",
            NotificationType::Reminder24hClient => "Reminder: {$booking->service_name_snapshot} at {$shop} tomorrow at {$when}. Ref {$booking->booking_ref}. Reply STOP to opt out.",
            NotificationType::Reminder2hClient => "Reminder: {$booking->service_name_snapshot} at {$shop} in 2 hours ({$when}). Ref {$booking->booking_ref}. Reply STOP to opt out.",
            NotificationType::BookingCancelledClient => "Cancelled: {$booking->service_name_snapshot} at {$shop} on {$when}. Ref {$booking->booking_ref}. Reply STOP to opt out.",
            NotificationType::BookingRescheduledClient => "Rescheduled at {$shop}: {$booking->service_name_snapshot} moved to {$when}. Ref {$booking->booking_ref}. Reply STOP to opt out.",
            NotificationType::BookingNoShowClient => "Marked no-show at {$shop}: {$booking->service_name_snapshot} on {$when}. Any deposit transfer is held 24h for review. Ref {$booking->booking_ref}.",
            NotificationType::NoShowReversedClient => "Update from {$shop}: your no-show status for {$booking->service_name_snapshot} on {$when} was reversed. Ref {$booking->booking_ref}.",
            NotificationType::NewBookingBarber => "New booking at {$shop}: {$booking->service_name_snapshot} on {$when}. Ref {$booking->booking_ref}.",
            NotificationType::CancelledBookingBarber => "Booking cancelled at {$shop}: {$booking->service_name_snapshot} on {$when}. Ref {$booking->booking_ref}.",
            NotificationType::RescheduledBookingBarber => "Booking rescheduled at {$shop}: {$booking->service_name_snapshot} moved to {$when}. Ref {$booking->booking_ref}.",
        };
    }
}
