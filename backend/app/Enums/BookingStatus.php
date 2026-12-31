<?php

namespace App\Enums;

enum BookingStatus: string
{
    case PendingPayment = 'pending_payment';
    case Booked = 'booked';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    /**
     * Statuses that hold a chair slot against double-booking.
     *
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return [
            self::PendingPayment->value,
            self::Booked->value,
            self::Confirmed->value,
        ];
    }

    public function isActive(): bool
    {
        return in_array($this, [
            self::PendingPayment,
            self::Booked,
            self::Confirmed,
        ], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::Completed,
            self::NoShow,
            self::Cancelled,
        ], true);
    }
}
