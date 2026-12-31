<?php

namespace App\Enums;

enum StripeOnboardingStatus: string
{
    case NotStarted = 'not_started';
    case Pending = 'pending';
    case Restricted = 'restricted';
    case Complete = 'complete';
}
