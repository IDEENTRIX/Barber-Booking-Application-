<?php

namespace App\Models;

use App\Enums\TransferStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $booking_id
 * @property int $shop_id
 * @property int $payment_id
 * @property string|null $destination_stripe_account_id
 * @property string|null $stripe_transfer_id
 * @property int $amount_minor
 * @property string $currency_code
 * @property string $reason
 * @property TransferStatus $status
 * @property Carbon|CarbonImmutable|null $scheduled_for
 * @property Carbon|CarbonImmutable|null $cancelled_at
 * @property int|null $cancelled_by_user_id
 * @property string $idempotency_key
 * @property string|null $failure_message
 * @property Carbon|CarbonImmutable|null $created_at
 * @property Carbon|CarbonImmutable|null $updated_at
 */
#[Fillable([
    'booking_id',
    'shop_id',
    'payment_id',
    'destination_stripe_account_id',
    'stripe_transfer_id',
    'amount_minor',
    'currency_code',
    'reason',
    'status',
    'scheduled_for',
    'cancelled_at',
    'cancelled_by_user_id',
    'idempotency_key',
    'failure_message',
])]
class StripeTransfer extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'status' => TransferStatus::class,
            'scheduled_for' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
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
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
