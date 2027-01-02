<?php

namespace App\Services;

use App\Contracts\StripeGatewayInterface;
use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\StripeOnboardingStatus;
use App\Enums\TransferStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Shop;
use App\Models\StripeRefund;
use App\Models\StripeTransfer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class DepositService
{
    public function __construct(
        private readonly StripeGatewayInterface $stripe,
        private readonly DepositLedgerService $ledger,
    ) {}

    /**
     * Creates (or returns) a PaymentIntent on the PLATFORM account (Separate Charges and Transfers).
     * Never uses auth holds.
     *
     * @return array{payment: Payment, client_secret: string}
     */
    public function createPaymentIntent(Booking $booking): array
    {
        if ($booking->status !== BookingStatus::PendingPayment) {
            throw new RuntimeException('Payment intents can only be created for pending_payment bookings.');
        }

        if ($booking->deposit_minor_snapshot <= 0) {
            throw new RuntimeException('This booking does not require a deposit.');
        }

        $idempotencyKey = "pi-booking-{$booking->booking_ref}-v1";

        /** @var Payment|null $existing */
        $existing = Payment::query()->where('idempotency_key', $idempotencyKey)->first();

        $intent = $this->stripe->createPaymentIntent([
            'amount' => $booking->deposit_minor_snapshot,
            'currency' => strtolower($booking->currency_code),
            'capture_method' => 'automatic',
            'automatic_payment_methods' => ['enabled' => true],
            'transfer_group' => $booking->booking_ref,
            'metadata' => [
                'booking_ref' => $booking->booking_ref,
                'booking_id' => (string) $booking->id,
                'shop_id' => (string) $booking->shop_id,
            ],
        ], $idempotencyKey);

        if ($existing !== null) {
            return [
                'payment' => $existing,
                'client_secret' => $intent['client_secret'],
            ];
        }

        $payment = Payment::query()->create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => $intent['id'],
            'amount_minor' => $booking->deposit_minor_snapshot,
            'currency_code' => $booking->currency_code,
            'status' => PaymentStatus::RequiresPayment,
            'idempotency_key' => $idempotencyKey,
        ]);

        return [
            'payment' => $payment,
            'client_secret' => $intent['client_secret'],
        ];
    }

    /**
     * Initiates an idempotent full deposit refund (client/barber cancel, late-payment conflict, admin removal).
     */
    public function initiateRefund(Booking $booking, string $reason): ?StripeRefund
    {
        if ($booking->deposit_minor_snapshot <= 0) {
            return null;
        }

        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->where('booking_id', $booking->id)
            ->whereIn('status', [PaymentStatus::Succeeded->value, PaymentStatus::Disputed->value])
            ->latest('id')
            ->first();

        if ($payment === null) {
            return null;
        }

        $idempotencyKey = "refund-booking-{$booking->id}-{$reason}";

        /** @var StripeRefund|null $existing */
        $existing = StripeRefund::query()->where('idempotency_key', $idempotencyKey)->first();
        if ($existing !== null) {
            return $existing;
        }

        /** @var StripeRefund|null $alreadyRefunded */
        $alreadyRefunded = StripeRefund::query()
            ->where('booking_id', $booking->id)
            ->whereIn('status', [RefundStatus::Pending->value, RefundStatus::Succeeded->value])
            ->first();
        if ($alreadyRefunded !== null) {
            return $alreadyRefunded;
        }

        $refund = StripeRefund::query()->create([
            'booking_id' => $booking->id,
            'payment_id' => $payment->id,
            'amount_minor' => $payment->amount_minor,
            'currency_code' => $payment->currency_code,
            'reason' => $reason,
            'status' => RefundStatus::Pending,
            'idempotency_key' => $idempotencyKey,
        ]);

        $this->ledger->record(
            booking: $booking,
            entryType: LedgerEntryType::RefundInitiated,
            direction: LedgerDirection::Debit,
            amountMinor: $payment->amount_minor,
            actorType: 'system',
            paymentId: $payment->id,
            idempotencyKey: "ledger-{$idempotencyKey}-init",
            notes: "Refund initiated ({$reason})",
        );

        try {
            $stripeRefund = $this->stripe->createRefund([
                'payment_intent' => $payment->stripe_payment_intent_id,
                'amount' => $payment->amount_minor,
                'metadata' => [
                    'booking_ref' => $booking->booking_ref,
                    'reason' => $reason,
                ],
            ], $idempotencyKey);

            $refund->stripe_refund_id = $stripeRefund['id'];

            if ($stripeRefund['status'] === 'failed') {
                $refund->status = RefundStatus::Failed;
                $refund->failure_message = $stripeRefund['failure_reason'] ?? 'Stripe refund failed.';
                $refund->save();

                $booking->deposit_status = DepositStatus::RefundFailed;
                $booking->save();

                $this->ledger->record(
                    booking: $booking,
                    entryType: LedgerEntryType::RefundFailed,
                    direction: LedgerDirection::Info,
                    amountMinor: $payment->amount_minor,
                    actorType: 'system',
                    paymentId: $payment->id,
                    stripeObjectType: 'refund',
                    stripeObjectId: $stripeRefund['id'],
                    idempotencyKey: "ledger-{$idempotencyKey}-failed",
                    notes: $refund->failure_message,
                );
            } else {
                $refund->status = $stripeRefund['status'] === 'succeeded' ? RefundStatus::Succeeded : RefundStatus::Pending;
                $refund->save();

                $booking->deposit_status = $refund->status === RefundStatus::Succeeded
                    ? DepositStatus::Refunded
                    : DepositStatus::RefundPending;
                $booking->save();

                if ($refund->status === RefundStatus::Succeeded) {
                    $payment->status = PaymentStatus::Refunded;
                    $payment->save();

                    $this->ledger->record(
                        booking: $booking,
                        entryType: LedgerEntryType::RefundSucceeded,
                        direction: LedgerDirection::Debit,
                        amountMinor: $payment->amount_minor,
                        actorType: 'system',
                        paymentId: $payment->id,
                        stripeObjectType: 'refund',
                        stripeObjectId: $stripeRefund['id'],
                        idempotencyKey: "ledger-{$idempotencyKey}-succeeded",
                    );
                }
            }
        } catch (Throwable $e) {
            $refund->status = RefundStatus::Failed;
            $refund->failure_message = substr($e->getMessage(), 0, 255);
            $refund->save();

            $booking->deposit_status = DepositStatus::RefundFailed;
            $booking->save();

            $this->ledger->record(
                booking: $booking,
                entryType: LedgerEntryType::RefundFailed,
                direction: LedgerDirection::Info,
                amountMinor: $payment->amount_minor,
                actorType: 'system',
                paymentId: $payment->id,
                idempotencyKey: "ledger-{$idempotencyKey}-exception",
                notes: $refund->failure_message,
            );
        }

        return $refund;
    }

    /**
     * Marks deposit applied (completed) or kept (no_show / late_cancel) and initiates an idempotent Stripe transfer
     * using source_transaction + transfer_group. Safely parks transfer as pending if barber onboarding is incomplete.
     */
    public function initiateTransfer(Booking $booking, string $outcome): ?StripeTransfer
    {
        if (! in_array($outcome, ['completed', 'no_show', 'late_cancel'], true)) {
            throw new RuntimeException("Invalid transfer outcome: {$outcome}");
        }

        if ($booking->deposit_minor_snapshot <= 0) {
            return null;
        }

        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->where('booking_id', $booking->id)
            ->where('status', PaymentStatus::Succeeded->value)
            ->latest('id')
            ->first();

        if ($payment === null) {
            return null;
        }

        $idempotencyKey = "transfer-booking-{$booking->id}-{$outcome}";

        /** @var StripeTransfer|null $existing */
        $existing = StripeTransfer::query()->where('idempotency_key', $idempotencyKey)->first();
        if ($existing !== null) {
            if ($existing->status === TransferStatus::Cancelled) {
                return $existing;
            }
            if ($existing->status === TransferStatus::Succeeded || $existing->stripe_transfer_id !== null) {
                return $existing;
            }
            if ($existing->scheduled_for !== null && $existing->scheduled_for->gt(now('UTC'))) {
                return $existing;
            }
        }

        $shop = $booking->shop;

        DB::transaction(function () use ($booking, $outcome, $payment): void {
            $booking->deposit_status = $outcome === 'completed' ? DepositStatus::Applied : DepositStatus::Kept;
            $booking->save();

            $this->ledger->record(
                booking: $booking,
                entryType: $outcome === 'completed' ? LedgerEntryType::DepositApplied : LedgerEntryType::DepositKept,
                direction: LedgerDirection::Info,
                amountMinor: $payment->amount_minor,
                actorType: 'system',
                paymentId: $payment->id,
                idempotencyKey: "ledger-outcome-{$booking->id}-{$outcome}",
                notes: "Deposit marked {$booking->deposit_status->value}",
            );
        });

        // Handle incomplete barber onboarding safely without losing payout intent
        if ($shop->stripe_account_id === null || ! $shop->payouts_enabled || $shop->stripe_onboarding_status !== StripeOnboardingStatus::Complete) {
            if ($existing !== null) {
                $existing->failure_message = 'Awaiting completed Stripe Connect onboarding.';
                $existing->save();

                return $existing;
            }

            return StripeTransfer::query()->create([
                'booking_id' => $booking->id,
                'shop_id' => $shop->id,
                'payment_id' => $payment->id,
                'destination_stripe_account_id' => $shop->stripe_account_id,
                'amount_minor' => $payment->amount_minor,
                'currency_code' => $payment->currency_code,
                'reason' => $outcome,
                'status' => TransferStatus::Pending,
                'idempotency_key' => $idempotencyKey,
                'failure_message' => 'Awaiting completed Stripe Connect onboarding.',
            ]);
        }

        $transfer = $existing ?? StripeTransfer::query()->create([
            'booking_id' => $booking->id,
            'shop_id' => $shop->id,
            'payment_id' => $payment->id,
            'destination_stripe_account_id' => $shop->stripe_account_id,
            'amount_minor' => $payment->amount_minor,
            'currency_code' => $payment->currency_code,
            'reason' => $outcome,
            'status' => TransferStatus::Pending,
            'idempotency_key' => $idempotencyKey,
        ]);

        if ($transfer->destination_stripe_account_id === null) {
            $transfer->destination_stripe_account_id = $shop->stripe_account_id;
            $transfer->save();
        }

        $this->ledger->record(
            booking: $booking,
            entryType: LedgerEntryType::TransferInitiated,
            direction: LedgerDirection::Debit,
            amountMinor: $payment->amount_minor,
            actorType: 'system',
            paymentId: $payment->id,
            idempotencyKey: "ledger-{$idempotencyKey}-init",
        );

        try {
            $params = [
                'amount' => $payment->amount_minor,
                'currency' => strtolower($payment->currency_code),
                'destination' => $shop->stripe_account_id,
                'transfer_group' => $booking->booking_ref,
                'metadata' => [
                    'booking_ref' => $booking->booking_ref,
                    'outcome' => $outcome,
                ],
            ];

            if ($payment->stripe_charge_id !== null) {
                $params['source_transaction'] = $payment->stripe_charge_id;
            }

            $stripeTransfer = $this->stripe->createTransfer($params, $idempotencyKey);

            $transfer->stripe_transfer_id = $stripeTransfer['id'];
            $transfer->status = TransferStatus::Succeeded;
            $transfer->save();

            $this->ledger->record(
                booking: $booking,
                entryType: LedgerEntryType::TransferSucceeded,
                direction: LedgerDirection::Debit,
                amountMinor: $payment->amount_minor,
                actorType: 'system',
                paymentId: $payment->id,
                stripeObjectType: 'transfer',
                stripeObjectId: $stripeTransfer['id'],
                idempotencyKey: "ledger-{$idempotencyKey}-succeeded",
            );
        } catch (Throwable $e) {
            $transfer->status = TransferStatus::Failed;
            $transfer->failure_message = substr($e->getMessage(), 0, 255);
            $transfer->save();

            $this->ledger->record(
                booking: $booking,
                entryType: LedgerEntryType::TransferFailed,
                direction: LedgerDirection::Info,
                amountMinor: $payment->amount_minor,
                actorType: 'system',
                paymentId: $payment->id,
                idempotencyKey: "ledger-{$idempotencyKey}-failed",
                notes: $transfer->failure_message,
            );
        }

        return $transfer;
    }

    /**
     * Schedules a 24-hour delayed transfer for a no-show booking so barbers or admins can review/undo first.
     */
    public function scheduleNoShowTransfer(Booking $booking): ?StripeTransfer
    {
        if ($booking->deposit_minor_snapshot <= 0) {
            return null;
        }

        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->where('booking_id', $booking->id)
            ->where('status', PaymentStatus::Succeeded->value)
            ->latest('id')
            ->first();

        if ($payment === null) {
            return null;
        }

        $dueAt = $booking->no_show_transfer_due_at !== null
            ? CarbonImmutable::instance($booking->no_show_transfer_due_at)->utc()
            : now('UTC')->toImmutable()->addHours(24);

        $idempotencyKey = "transfer-booking-{$booking->id}-no_show";

        $transfer = StripeTransfer::query()->firstOrCreate(
            ['idempotency_key' => $idempotencyKey],
            [
                'booking_id' => $booking->id,
                'shop_id' => $booking->shop_id,
                'payment_id' => $payment->id,
                'destination_stripe_account_id' => $booking->shop->stripe_account_id,
                'amount_minor' => $payment->amount_minor,
                'currency_code' => $payment->currency_code,
                'reason' => 'no_show',
                'status' => TransferStatus::Pending,
                'scheduled_for' => $dueAt,
            ],
        );

        // If previously cancelled by an earlier undo and re-marked no-show, reschedule it cleanly.
        if ($transfer->status === TransferStatus::Cancelled) {
            $transfer->status = TransferStatus::Pending;
            $transfer->scheduled_for = $dueAt;
            $transfer->cancelled_at = null;
            $transfer->cancelled_by_user_id = null;
            $transfer->failure_message = null;
            $transfer->save();
        }

        $booking->deposit_status = DepositStatus::Kept;
        $booking->save();

        $this->ledger->record(
            booking: $booking,
            entryType: LedgerEntryType::NoShowTransferScheduled,
            direction: LedgerDirection::Info,
            amountMinor: $payment->amount_minor,
            actorType: 'system',
            paymentId: $payment->id,
            idempotencyKey: "ledger-noshow-hold-{$booking->id}-{$dueAt->timestamp}",
            notes: "No-show deposit transfer held until {$dueAt->toIso8601ZuluString()}",
        );

        return $transfer;
    }

    public function recordNoShowReversedLedger(Booking $booking, ?int $actorUserId, string $actorRole, ?string $reason = null): void
    {
        if ($booking->deposit_minor_snapshot <= 0) {
            return;
        }

        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->where('booking_id', $booking->id)
            ->where('status', PaymentStatus::Succeeded->value)
            ->latest('id')
            ->first();

        $this->ledger->record(
            booking: $booking,
            entryType: LedgerEntryType::NoShowReversed,
            direction: LedgerDirection::Info,
            amountMinor: $payment !== null ? $payment->amount_minor : $booking->deposit_minor_snapshot,
            actorType: $actorRole,
            paymentId: $payment?->id,
            idempotencyKey: 'ledger-noshow-reversed-'.$booking->id.'-'.now('UTC')->timestamp.'-'.uniqid(),
            notes: $reason ?? 'No-show reversed; pending transfer cancelled and deposit restored to held.',
            metadata: ['actor_user_id' => $actorUserId],
        );
    }

    /**
     * Creates or reuses an Express connected account and returns an onboarding Account Link URL.
     */
    public function createOnboardingLink(Shop $shop, string $returnUrl, string $refreshUrl): string
    {
        if ($shop->stripe_account_id === null) {
            $account = $this->stripe->createExpressAccount([
                'type' => 'express',
                'country' => $shop->country_code,
                'capabilities' => [
                    'card_payments' => ['requested' => true],
                    'transfers' => ['requested' => true],
                ],
                'metadata' => ['shop_id' => (string) $shop->id],
            ], "connect-account-shop-{$shop->id}");

            $shop->stripe_account_id = $account['id'];
            $shop->stripe_onboarding_status = StripeOnboardingStatus::Pending;
            $shop->save();
        }

        return $this->stripe->createAccountLink($shop->stripe_account_id, $returnUrl, $refreshUrl)['url'];
    }
}
