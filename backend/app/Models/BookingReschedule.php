<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $booking_id
 * @property int $schedule_version
 * @property int $from_chair_id
 * @property int $to_chair_id
 * @property Carbon|CarbonImmutable $from_starts_at
 * @property Carbon|CarbonImmutable $from_ends_at
 * @property Carbon|CarbonImmutable $to_starts_at
 * @property Carbon|CarbonImmutable $to_ends_at
 * @property int|null $actor_user_id
 * @property string $actor_type
 * @property string|null $reason
 * @property Carbon|CarbonImmutable $created_at
 * @property-read Booking $booking
 * @property-read Chair $fromChair
 * @property-read Chair $toChair
 * @property-read User|null $actor
 */
#[Fillable([
    'booking_id',
    'schedule_version',
    'from_chair_id',
    'to_chair_id',
    'from_starts_at',
    'from_ends_at',
    'to_starts_at',
    'to_ends_at',
    'actor_user_id',
    'actor_type',
    'reason',
    'created_at',
])]
class BookingReschedule extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'schedule_version' => 'integer',
            'from_starts_at' => 'immutable_datetime',
            'from_ends_at' => 'immutable_datetime',
            'to_starts_at' => 'immutable_datetime',
            'to_ends_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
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
     * @return BelongsTo<Chair, $this>
     */
    public function fromChair(): BelongsTo
    {
        return $this->belongsTo(Chair::class, 'from_chair_id');
    }

    /**
     * @return BelongsTo<Chair, $this>
     */
    public function toChair(): BelongsTo
    {
        return $this->belongsTo(Chair::class, 'to_chair_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
