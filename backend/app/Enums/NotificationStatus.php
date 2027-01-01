<?php

namespace App\Enums;

enum NotificationStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case SkippedStatusChanged = 'skipped_status_changed';
    case SkippedPastDue = 'skipped_past_due';
    case SkippedOptedOut = 'skipped_opted_out';
    case SkippedStaleSchedule = 'skipped_stale_schedule';
    case Failed = 'failed';
}
