<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use Carbon\CarbonImmutable;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $booking_ref
 * @property int $shop_id
 * @property int $chair_id
 * @property int $client_user_id
 * @property int $service_id
 * @property string $service_name_snapshot
 * @property int $duration_minutes_snapshot
 * @property int $price_minor_snapshot
 * @property int $deposit_minor_snapshot
 * @property string $currency_code
 * @property Carbon|CarbonImmutable $starts_at
 * @property Carbon|CarbonImmutable $ends_at
 * @property string $shop_timezone_snapshot
 * @property BookingStatus $status
 * @property DepositStatus $deposit_status
 * @property Carbon|CarbonImmutable|null $hold_expires_at
 * @property string $client_name_snapshot
 * @property string $client_email_snapshot
 * @property string|null $client_phone_snapshot
 * @property string|null $notes
 * @property string|null $cancelled_by_role
 * @property string|null $cancellation_reason
 * @property Carbon|CarbonImmutable|null $confirmed_at
 * @property Carbon|CarbonImmutable|null $completed_at
 * @property Carbon|CarbonImmutable|null $no_show_at
 * @property Carbon|CarbonImmutable|null $cancelled_at
 * @property Carbon|CarbonImmutable|null $expired_at
 * @property Carbon|CarbonImmutable|null $created_at
 * @property Carbon|CarbonImmutable|null $updated_at
 * @property-read Shop $shop
 * @property-read Chair $chair
 * @property-read User $client
 * @property-read Service $service
 */
#[Fillable(['notes'])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_minutes_snapshot' => 'integer',
            'price_minor_snapshot' => 'integer',
            'deposit_minor_snapshot' => 'integer',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'status' => BookingStatus::class,
            'deposit_status' => DepositStatus::class,
            'hold_expires_at' => 'immutable_datetime',
            'confirmed_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'no_show_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'expired_at' => 'immutable_datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'booking_ref';
    }

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * @return BelongsTo<Chair, $this>
     */
    public function chair(): BelongsTo
    {
        return $this->belongsTo(Chair::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_user_id');
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return HasMany<BookingStatusHistory, $this>
     */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }
}
