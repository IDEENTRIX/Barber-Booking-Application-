<?php

namespace App\Mail;

use App\Enums\NotificationType;
use App\Models\Booking;
use DateTimeZone;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Booking $booking,
        public readonly NotificationType $type,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->headline(),
        );
    }

    public function content(): Content
    {
        $tz = new DateTimeZone($this->booking->shop_timezone_snapshot);
        $localWhen = $this->booking->starts_at->setTimezone($tz)->format('D, M j, Y g:i A');

        return new Content(
            view: 'emails.booking-notification',
            with: [
                'headline' => $this->headline(),
                'summary' => $this->summary(),
                'bookingRef' => $this->booking->booking_ref,
                'shopName' => $this->booking->shop->name,
                'serviceName' => $this->booking->service_name_snapshot,
                'localWhen' => $localWhen,
                'timezone' => $this->booking->shop_timezone_snapshot,
            ],
        );
    }

    private function headline(): string
    {
        return match ($this->type) {
            NotificationType::BookingConfirmedClient => 'Booking confirmed',
            NotificationType::Reminder24hClient => 'Reminder: appointment tomorrow',
            NotificationType::Reminder2hClient => 'Reminder: appointment in 2 hours',
            NotificationType::BookingCancelledClient => 'Booking cancelled',
            NotificationType::BookingRescheduledClient => 'Booking rescheduled',
            NotificationType::BookingNoShowClient => 'Appointment marked as no-show',
            NotificationType::NoShowReversedClient => 'No-show status reversed',
            NotificationType::NewBookingBarber => 'New booking received',
            NotificationType::CancelledBookingBarber => 'Booking cancelled by client/shop',
            NotificationType::RescheduledBookingBarber => 'Booking rescheduled',
        };
    }

    private function summary(): string
    {
        $shopName = $this->booking->shop->name;

        return match ($this->type) {
            NotificationType::BookingConfirmedClient => "Your appointment at {$shopName} is confirmed.",
            NotificationType::Reminder24hClient => "Friendly reminder about your upcoming appointment at {$shopName}.",
            NotificationType::Reminder2hClient => "Your appointment at {$shopName} starts in about 2 hours.",
            NotificationType::BookingCancelledClient => "Your appointment at {$shopName} has been cancelled. Check your booking details for your deposit refund or cut-off policy outcome.",
            NotificationType::BookingRescheduledClient => "Your appointment at {$shopName} has been moved to a new time. Your existing deposit carries over with no additional charge.",
            NotificationType::BookingNoShowClient => "Your appointment at {$shopName} was marked as a no-show after the shop's grace period. Any deposit transfer is held for 24 hours for review.",
            NotificationType::NoShowReversedClient => "The no-show status on your appointment at {$shopName} has been reversed and your deposit remains held.",
            NotificationType::NewBookingBarber => "A new appointment has been booked at {$shopName}.",
            NotificationType::CancelledBookingBarber => "An appointment at {$shopName} has been cancelled.",
            NotificationType::RescheduledBookingBarber => "An appointment at {$shopName} has been rescheduled to a new slot.",
        };
    }
}
