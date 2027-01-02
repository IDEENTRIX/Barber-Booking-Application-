<?php

namespace App\Enums;

enum LedgerEntryType: string
{
    case ChargeSucceeded = 'charge_succeeded';
    case ChargeFailed = 'charge_failed';
    case DepositApplied = 'deposit_applied';
    case DepositKept = 'deposit_kept';
    case NoShowTransferScheduled = 'no_show_transfer_scheduled';
    case NoShowReversed = 'no_show_reversed';
    case RefundInitiated = 'refund_initiated';
    case RefundSucceeded = 'refund_succeeded';
    case RefundFailed = 'refund_failed';
    case TransferInitiated = 'transfer_initiated';
    case TransferSucceeded = 'transfer_succeeded';
    case TransferFailed = 'transfer_failed';
    case TransferReversed = 'transfer_reversed';
    case DisputeOpened = 'dispute_opened';
    case DisputeWon = 'dispute_won';
    case DisputeLost = 'dispute_lost';
    case ManualAdjustment = 'manual_adjustment';
}
