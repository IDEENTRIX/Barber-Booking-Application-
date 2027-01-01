<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAsClient(User $user, Booking $booking): bool
    {
        return $user->id === $booking->client_user_id;
    }

    public function cancelAsClient(User $user, Booking $booking): bool
    {
        return $user->id === $booking->client_user_id;
    }

    public function rescheduleAsClient(User $user, Booking $booking): bool
    {
        return $user->id === $booking->client_user_id;
    }

    public function viewAsBarber(User $user, Booking $booking): bool
    {
        return $user->id === $booking->shop->owner_id
            || $user->id === $booking->chair->barber_user_id
            || $user->isAdmin();
    }

    public function manageAsBarber(User $user, Booking $booking): bool
    {
        return $user->id === $booking->shop->owner_id
            || $user->id === $booking->chair->barber_user_id;
    }
}
