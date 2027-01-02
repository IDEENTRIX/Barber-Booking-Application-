<?php

namespace App\Enums;

enum DepositStatus: string
{
    case None = 'none';
    case Pending = 'pending';
    case Paid = 'paid';
    case Applied = 'applied';
    case Kept = 'kept';
    case RefundPending = 'refund_pending';
    case Refunded = 'refunded';
    case RefundFailed = 'refund_failed';
    case Disputed = 'disputed';
    case DisputeLost = 'dispute_lost';
}
