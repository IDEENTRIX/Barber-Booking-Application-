<?php

namespace App\Models;

use App\Enums\RefundStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $booking_id
 * @property int $payment_id
 * @property string|null $stripe_refund_id
 * @property int $amount_minor
 * @property string $currency_code
 * @property string $reason
 * @property RefundStatus $status
 * @property string $idempotency_key
 * @property string|null $failure_message
 * @property Carbon|CarbonImmutable|null $created_at
 * @property Carbon|CarbonImmutable|null $updated_at
 */
#[Fillable([
    'booking_id',
    'payment_id',
    'stripe_refund_id',
    'amount_minor',
    'currency_code',
    'reason',
    'status',
    'idempotency_key',
    'failure_message',
])]
class StripeRefund extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'status' => RefundStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
