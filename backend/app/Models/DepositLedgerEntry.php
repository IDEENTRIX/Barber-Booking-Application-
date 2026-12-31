<?php

namespace App\Models;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Append-only ledger of every deposit event.
 *
 * @property int $id
 * @property int $booking_id
 * @property int $shop_id
 * @property int|null $payment_id
 * @property LedgerEntryType $entry_type
 * @property LedgerDirection $direction
 * @property int $amount_minor
 * @property string $currency_code
 * @property string|null $stripe_object_type
 * @property string|null $stripe_object_id
 * @property string|null $idempotency_key
 * @property string $actor_type
 * @property string|null $notes
 * @property array<string, mixed>|null $metadata
 * @property Carbon|CarbonImmutable $created_at
 */
#[Fillable([
    'booking_id',
    'shop_id',
    'payment_id',
    'entry_type',
    'direction',
    'amount_minor',
    'currency_code',
    'stripe_object_type',
    'stripe_object_id',
    'idempotency_key',
    'actor_type',
    'notes',
    'metadata',
    'created_at',
])]
class DepositLedgerEntry extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entry_type' => LedgerEntryType::class,
            'direction' => LedgerDirection::class,
            'amount_minor' => 'integer',
            'metadata' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Deposit ledger entries are append-only and cannot be updated.');
        });

        static::deleting(function (): never {
            throw new LogicException('Deposit ledger entries are append-only and cannot be deleted.');
        });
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
