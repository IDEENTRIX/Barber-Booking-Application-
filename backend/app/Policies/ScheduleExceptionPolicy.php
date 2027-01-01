<?php

namespace App\Policies;

use App\Models\ScheduleException;
use App\Models\User;

class ScheduleExceptionPolicy
{
    public function view(User $user, ScheduleException $exception): bool
    {
        return $user->id === $exception->shop->owner_id
            || ($exception->chair_id !== null && $exception->chair?->barber_user_id === $user->id)
            || $user->isAdmin();
    }

    public function delete(User $user, ScheduleException $exception): bool
    {
        return $user->id === $exception->shop->owner_id
            || ($exception->chair_id !== null && $exception->chair?->barber_user_id === $user->id);
    }
}
