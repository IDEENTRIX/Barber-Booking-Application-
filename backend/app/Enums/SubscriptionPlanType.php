<?php

namespace App\Enums;

enum SubscriptionPlanType: string
{
    case None = 'none';
    case PerChair = 'per_chair';
    case WholeShop = 'whole_shop';
}
