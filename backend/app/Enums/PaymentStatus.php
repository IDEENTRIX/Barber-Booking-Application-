<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case RequiresPayment = 'requires_payment';
    case Processing = 'processing';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Refunded = 'refunded';
    case PartiallyRefunded = 'partially_refunded';
    case Disputed = 'disputed';
    case DisputeLost = 'dispute_lost';
}
