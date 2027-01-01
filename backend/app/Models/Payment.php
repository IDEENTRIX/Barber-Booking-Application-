<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $booking_id
 * @property string $stripe_payment_intent_id
 * @property string|null $stripe_charge_id
 * @property int $amount_minor
 * @property string $currency_code
 * @property PaymentStatus $status
 * @property string $idempotency_key
 * @property string|null $failure_code
 * @property string|null $failure_message
 * @property Carbon|CarbonImmutable|null $paid_at
 * @property Carbon|CarbonImmutable|null $created_at
 * @property Carbon|CarbonImmutable|null $updated_at
 * @property-read Booking $booking
 */
#[Fillable([
    'booking_id',
    'stripe_payment_intent_id',
    'stripe_charge_id',
    'amount_minor',
    'currency_code',
    'status',
    'idempotency_key',
    'failure_code',
    'failure_message',
    'paid_at',
])]
class Payment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'status' => PaymentStatus::class,
            'paid_at' => 'immutable_datetime',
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
     * @return HasMany<StripeRefund, $this>
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(StripeRefund::class);
    }
}
