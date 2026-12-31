<?php

namespace App\Policies;

use App\Models\Shop;
use App\Models\User;

class ShopPolicy
{
    public function view(?User $user, Shop $shop): bool
    {
        if ($shop->is_published) {
            return true;
        }

        return $user !== null && ($user->id === $shop->owner_id || $user->isAdmin());
    }

    public function manage(User $user, Shop $shop): bool
    {
        return $user->id === $shop->owner_id;
    }

    public function create(User $user): bool
    {
        return $user->isShopOwner();
    }

    public function update(User $user, Shop $shop): bool
    {
        return $user->id === $shop->owner_id;
    }

    public function delete(User $user, Shop $shop): bool
    {
        return $user->isAdmin();
    }
}
