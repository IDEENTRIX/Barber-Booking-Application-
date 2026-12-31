<?php

namespace App\Enums;

enum UserRole: string
{
    case Client = 'client';
    case Barber = 'barber';
    case ShopOwner = 'shop_owner';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Client => 'Client',
            self::Barber => 'Barber',
            self::ShopOwner => 'Shop Owner',
            self::Admin => 'Platform Admin',
        };
    }

    public function canAccessBarberDashboard(): bool
    {
        return match ($this) {
            self::Barber, self::ShopOwner => true,
            self::Client, self::Admin => false,
        };
    }

    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }
}
