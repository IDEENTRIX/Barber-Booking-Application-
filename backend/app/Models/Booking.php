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
 * @property string $source
 * @property int $shop_id
 * @property int $chair_id
 * @property int|null $client_user_id
 * @property int|null $created_by_user_id
 * @property int $service_id
 * @property string $service_name_snapshot
 * @property int $duration_minutes_snapshot
 * @property int $buffer_minutes_snapshot
 * @property int $price_minor_snapshot
 * @property int $deposit_minor_snapshot
 * @property string $currency_code
 * @property int|null $cancellation_cutoff_minutes_snapshot
 * @property Carbon|CarbonImmutable|null $policy_accepted_at
 * @property Carbon|CarbonImmutable $starts_at
 * @property Carbon|CarbonImmutable $ends_at
 * @property Carbon|CarbonImmutable $blocked_ends_at
 * @property string $shop_timezone_snapshot
 * @property BookingStatus $status
 * @property DepositStatus $deposit_status
 * @property Carbon|CarbonImmutable|null $hold_expires_at
 * @property int $reschedule_count
 * @property Carbon|CarbonImmutable|null $last_rescheduled_at
 * @property string|null $last_rescheduled_by_role
 * @property string $client_name_snapshot
 * @property string|null $client_email_snapshot
 * @property string|null $client_phone_snapshot
 * @property bool $sms_consent_given
 * @property string|null $notes
 * @property string|null $cancelled_by_role
 * @property string|null $cancellation_reason
 * @property Carbon|CarbonImmutable|null $confirmed_at
 * @property Carbon|CarbonImmutable|null $completed_at
 * @property Carbon|CarbonImmutable|null $no_show_at
 * @property int|null $no_show_marked_by_user_id
 * @property Carbon|CarbonImmutable|null $no_show_transfer_due_at
 * @property string|null $pre_no_show_status
 * @property Carbon|CarbonImmutable|null $cancelled_at
 * @property Carbon|CarbonImmutable|null $expired_at
 * @property Carbon|CarbonImmutable|null $created_at
 * @property Carbon|CarbonImmutable|null $updated_at
 * @property-read Shop $shop
 * @property-read Chair $chair
 * @property-read User|null $client
 * @property-read Service $service
 */
#[Fillable(['notes'])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'reschedule_count' => 0,
        'source' => 'online',
        'sms_consent_given' => true,
        'buffer_minutes_snapshot' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            if ($booking->getAttribute('blocked_ends_at') === null && $booking->getAttribute('ends_at') !== null) {
                $booking->blocked_ends_at = CarbonImmutable::instance($booking->ends_at)
                    ->utc()
                    ->addMinutes((int) $booking->buffer_minutes_snapshot);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_minutes_snapshot' => 'integer',
            'buffer_minutes_snapshot' => 'integer',
            'price_minor_snapshot' => 'integer',
            'deposit_minor_snapshot' => 'integer',
            'cancellation_cutoff_minutes_snapshot' => 'integer',
            'policy_accepted_at' => 'immutable_datetime',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'blocked_ends_at' => 'immutable_datetime',
            'status' => BookingStatus::class,
            'deposit_status' => DepositStatus::class,
            'sms_consent_given' => 'boolean',
            'hold_expires_at' => 'immutable_datetime',
            'reschedule_count' => 'integer',
            'last_rescheduled_at' => 'immutable_datetime',
            'confirmed_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'no_show_at' => 'immutable_datetime',
            'no_show_transfer_due_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'expired_at' => 'immutable_datetime',
        ];
    }

    public function noShowEligibleAtUtc(): CarbonImmutable
    {
        $grace = $this->relationLoaded('shop') ? $this->shop->no_show_grace_minutes : (int) ($this->shop()->value('no_show_grace_minutes') ?? 10);

        return CarbonImmutable::instance($this->starts_at)->utc()->addMinutes($grace);
    }

    public function isNoShowEligible(?CarbonImmutable $nowUtc = null): bool
    {
        $now = ($nowUtc ?? CarbonImmutable::now('UTC'))->utc();

        return $now->gte($this->noShowEligibleAtUtc());
    }

    public function cancellationCutoffAtUtc(): ?CarbonImmutable
    {
        if ($this->cancellation_cutoff_minutes_snapshot === null || $this->cancellation_cutoff_minutes_snapshot === 0) {
            return null;
        }

        return CarbonImmutable::instance($this->starts_at)
            ->utc()
            ->subMinutes($this->cancellation_cutoff_minutes_snapshot);
    }

    public function isWithinFreeCancellationWindow(?CarbonImmutable $nowUtc = null): bool
    {
        if ($this->cancellation_cutoff_minutes_snapshot === null) {
            return true;
        }

        if ($this->cancellation_cutoff_minutes_snapshot === 0) {
            return false;
        }

        $cutoffAt = $this->cancellationCutoffAtUtc();
        if ($cutoffAt === null) {
            return true;
        }

        $now = ($nowUtc ?? CarbonImmutable::now('UTC'))->utc();

        return $now->lt($cutoffAt);
    }

    public function canClientReschedule(?CarbonImmutable $nowUtc = null): bool
    {
        if (! in_array($this->status, [BookingStatus::Booked, BookingStatus::Confirmed], true)) {
            return false;
        }

        return $this->isWithinFreeCancellationWindow($nowUtc);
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
        return $this->belongsTo(Shop::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Chair, $this>
     */
    public function chair(): BelongsTo
    {
        return $this->belongsTo(Chair::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_user_id')->withTrashed();
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    /**
     * @return HasMany<BookingStatusHistory, $this>
     */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * @return HasMany<BookingReschedule, $this>
     */
    public function reschedules(): HasMany
    {
        return $this->hasMany(BookingReschedule::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * @return HasMany<StripeTransfer, $this>
     */
    public function transfers(): HasMany
    {
        return $this->hasMany(StripeTransfer::class)->orderByDesc('id');
    }
}
