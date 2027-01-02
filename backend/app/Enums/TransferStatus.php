<?php

namespace App\Enums;

enum TransferStatus: string
{
    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Reversed = 'reversed';
    case Cancelled = 'cancelled';
}
