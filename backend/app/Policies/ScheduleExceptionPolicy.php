<?php

namespace App\Policies;

use App\Models\ScheduleException;
use App\Models\User;

class ScheduleExceptionPolicy
{
    public function view(User $user, ScheduleException $exception): bool
    {
        return $user->id === $exception->shop->owner_id || $user->isAdmin();
    }

    public function delete(User $user, ScheduleException $exception): bool
    {
        return $user->id === $exception->shop->owner_id;
    }
}
