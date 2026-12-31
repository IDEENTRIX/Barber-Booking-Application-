<?php

namespace App\Policies;

use App\Models\ShopPhoto;
use App\Models\User;

class ShopPhotoPolicy
{
    public function view(User $user, ShopPhoto $photo): bool
    {
        return $user->id === $photo->shop->owner_id || $user->isAdmin();
    }

    public function update(User $user, ShopPhoto $photo): bool
    {
        return $user->id === $photo->shop->owner_id;
    }

    public function delete(User $user, ShopPhoto $photo): bool
    {
        return $user->id === $photo->shop->owner_id;
    }
}
