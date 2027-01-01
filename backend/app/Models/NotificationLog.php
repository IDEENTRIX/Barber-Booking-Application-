<?php

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $booking_id
 * @property int|null $recipient_user_id
 * @property NotificationType $notification_type
 * @property NotificationChannel $channel
 * @property int $schedule_version
 * @property string|null $destination_masked
 * @property Carbon|CarbonImmutable $scheduled_for
 * @property Carbon|CarbonImmutable|null $sent_at
 * @property NotificationStatus $status
 * @property string|null $provider_message_id
 * @property string|null $error_message
 * @property Carbon|CarbonImmutable|null $created_at
 * @property Carbon|CarbonImmutable|null $updated_at
 * @property-read Booking $booking
 * @property-read User|null $recipient
 */
#[Fillable([
    'booking_id',
    'recipient_user_id',
    'notification_type',
    'channel',
    'schedule_version',
    'destination_masked',
    'scheduled_for',
    'sent_at',
    'status',
    'provider_message_id',
    'error_message',
])]
class NotificationLog extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'notification_type' => NotificationType::class,
            'channel' => NotificationChannel::class,
            'schedule_version' => 'integer',
            'status' => NotificationStatus::class,
            'scheduled_for' => 'immutable_datetime',
            'sent_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }
}
