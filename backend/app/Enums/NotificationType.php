<?php

namespace App\Enums;

enum NotificationType: string
{
    case BookingConfirmedClient = 'booking_confirmed_client';
    case Reminder24hClient = 'reminder_24h_client';
    case Reminder2hClient = 'reminder_2h_client';
    case BookingCancelledClient = 'booking_cancelled_client';
    case NewBookingBarber = 'new_booking_barber';
    case CancelledBookingBarber = 'cancelled_booking_barber';

    public function isReminder(): bool
    {
        return $this === self::Reminder24hClient || $this === self::Reminder2hClient;
    }

    public function requiresActiveBooking(): bool
    {
        return match ($this) {
            self::BookingConfirmedClient,
            self::Reminder24hClient,
            self::Reminder2hClient,
            self::NewBookingBarber => true,
            self::BookingCancelledClient,
            self::CancelledBookingBarber => false,
        };
    }

    public function isBarberRecipient(): bool
    {
        return $this === self::NewBookingBarber || $this === self::CancelledBookingBarber;
    }
}
