<?php

namespace App\Services;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Models\Booking;
use App\Models\DepositLedgerEntry;

class DepositLedgerService
{
    /**
     * Append an immutable entry to deposit_ledger_entries.
     * Idempotent when an idempotencyKey is provided.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        Booking $booking,
        LedgerEntryType $entryType,
        LedgerDirection $direction,
        int $amountMinor,
        string $actorType,
        ?int $paymentId = null,
        ?string $stripeObjectType = null,
        ?string $stripeObjectId = null,
        ?string $idempotencyKey = null,
        ?string $notes = null,
        array $metadata = [],
    ): DepositLedgerEntry {
        if ($idempotencyKey !== null) {
            /** @var DepositLedgerEntry|null $existing */
            $existing = DepositLedgerEntry::query()
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                return $existing;
            }
        }

        return DepositLedgerEntry::query()->create([
            'booking_id' => $booking->id,
            'shop_id' => $booking->shop_id,
            'payment_id' => $paymentId,
            'entry_type' => $entryType,
            'direction' => $direction,
            'amount_minor' => max(0, $amountMinor),
            'currency_code' => $booking->currency_code,
            'stripe_object_type' => $stripeObjectType,
            'stripe_object_id' => $stripeObjectId,
            'idempotency_key' => $idempotencyKey,
            'actor_type' => $actorType,
            'notes' => $notes,
            'metadata' => $metadata !== [] ? $metadata : null,
            'created_at' => now('UTC')->toImmutable(),
        ]);
    }
}
