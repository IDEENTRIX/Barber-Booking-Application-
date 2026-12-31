<?php

namespace App\Policies;

use App\Models\Chair;
use App\Models\User;

class ChairPolicy
{
    public function view(User $user, Chair $chair): bool
    {
        return $user->id === $chair->shop->owner_id
            || $user->id === $chair->barber_user_id
            || $user->isAdmin();
    }

    public function update(User $user, Chair $chair): bool
    {
        return $user->id === $chair->shop->owner_id;
    }

    public function delete(User $user, Chair $chair): bool
    {
        return $user->id === $chair->shop->owner_id;
    }
}
