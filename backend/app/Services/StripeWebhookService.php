<?php

namespace App\Services;

use App\Enums\DepositStatus;
use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\StripeOnboardingStatus;
use App\Enums\TransferStatus;
use App\Jobs\IssueDepositRefundJob;
use App\Jobs\IssueDepositTransferJob;
use App\Models\Payment;
use App\Models\Shop;
use App\Models\StripeRefund;
use App\Models\StripeTransfer;
use App\Models\StripeWebhookEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Throwable;

class StripeWebhookService
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly DepositLedgerService $ledger,
        private readonly BookingNotificationService $notifications,
    ) {}

    /**
     * Processes a verified Stripe event strictly idempotently.
     *
     * @param  array<string, mixed>  $event
     * @return string Outcome key: processed | duplicate | ignored
     */
    public function handle(array $event, string $source = 'connect'): string
    {
        $eventId = (string) ($event['id'] ?? '');
        $eventType = (string) ($event['type'] ?? '');

        if ($eventId === '' || $eventType === '') {
            return 'ignored';
        }

        try {
            // Nested transaction creates a SAVEPOINT on PostgreSQL so duplicate webhooks
            // do not abort the enclosing transaction.
            $webhookEvent = DB::transaction(fn (): StripeWebhookEvent => StripeWebhookEvent::query()->create([
                'stripe_event_id' => $eventId,
                'event_type' => $eventType,
                'source' => $source,
                'payload' => $event,
                'status' => 'pending',
                'received_at' => now('UTC')->toImmutable(),
            ]));
        } catch (UniqueConstraintViolationException) {
            return 'duplicate';
        }

        try {
            /** @var array<string, mixed> $object */
            $object = is_array($event['data']['object'] ?? null) ? $event['data']['object'] : [];

            $outcome = match ($eventType) {
                'payment_intent.succeeded' => $this->handlePaymentSucceeded($eventId, $object),
                'payment_intent.payment_failed' => $this->handlePaymentFailed($eventId, $object),
                'charge.refunded' => $this->handleChargeRefunded($eventId, $object),
                'refund.failed' => $this->handleRefundFailed($eventId, $object),
                'transfer.created' => $this->handleTransferUpdated($eventId, $object, TransferStatus::Succeeded),
                'transfer.reversed' => $this->handleTransferUpdated($eventId, $object, TransferStatus::Reversed),
                'charge.dispute.created' => $this->handleDisputeCreated($eventId, $object),
                'charge.dispute.closed' => $this->handleDisputeClosed($eventId, $object),
                'account.updated' => $this->handleAccountUpdated($object),
                default => 'ignored',
            };

            $webhookEvent->status = $outcome;
            $webhookEvent->processed_at = now('UTC')->toImmutable();
            $webhookEvent->save();

            return $outcome;
        } catch (Throwable $e) {
            $webhookEvent->status = 'failed';
            $webhookEvent->error_message = substr($e->getMessage(), 0, 500);
            $webhookEvent->save();

            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $intent
     */
    private function handlePaymentSucceeded(string $eventId, array $intent): string
    {
        $intentId = (string) ($intent['id'] ?? '');
        $chargeId = isset($intent['latest_charge']) && is_string($intent['latest_charge'])
            ? $intent['latest_charge']
            : null;

        /** @var Payment|null $payment */
        $payment = Payment::query()->where('stripe_payment_intent_id', $intentId)->first();

        if ($payment === null) {
            return 'ignored';
        }

        $outcome = DB::transaction(function () use ($eventId, $payment, $chargeId): string {
            $payment->status = PaymentStatus::Succeeded;
            $payment->stripe_charge_id = $chargeId ?? $payment->stripe_charge_id;
            $payment->paid_at = $payment->paid_at ?? now('UTC')->toImmutable();
            $payment->save();

            $booking = $payment->booking;

            $this->ledger->record(
                booking: $booking,
                entryType: LedgerEntryType::ChargeSucceeded,
                direction: LedgerDirection::Credit,
                amountMinor: $payment->amount_minor,
                actorType: 'stripe_webhook',
                paymentId: $payment->id,
                stripeObjectType: 'payment_intent',
                stripeObjectId: $payment->stripe_payment_intent_id,
                idempotencyKey: "webhook-{$eventId}-charge-succeeded",
            );

            $confirm = $this->bookingService->confirmFromPayment($booking);

            return $confirm['outcome'];
        });

        if ($outcome === 'conflict_refund_required') {
            IssueDepositRefundJob::dispatch($payment->booking_id, 'late_payment_conflict');
        } elseif (in_array($outcome, ['booked', 'rebooked'], true)) {
            $this->notifications->scheduleBookingConfirmed($payment->booking->fresh());
        }

        return 'processed';
    }

    /**
     * @param  array<string, mixed>  $intent
     */
    private function handlePaymentFailed(string $eventId, array $intent): string
    {
        $intentId = (string) ($intent['id'] ?? '');
        /** @var Payment|null $payment */
        $payment = Payment::query()->where('stripe_payment_intent_id', $intentId)->first();

        if ($payment === null) {
            return 'ignored';
        }

        $lastError = is_array($intent['last_payment_error'] ?? null) ? $intent['last_payment_error'] : [];

        $payment->status = PaymentStatus::Failed;
        $payment->failure_code = isset($lastError['code']) ? (string) $lastError['code'] : null;
        $payment->failure_message = isset($lastError['message']) ? substr((string) $lastError['message'], 0, 255) : null;
        $payment->save();

        $this->ledger->record(
            booking: $payment->booking,
            entryType: LedgerEntryType::ChargeFailed,
            direction: LedgerDirection::Info,
            amountMinor: $payment->amount_minor,
            actorType: 'stripe_webhook',
            paymentId: $payment->id,
            stripeObjectType: 'payment_intent',
            stripeObjectId: $payment->stripe_payment_intent_id,
            idempotencyKey: "webhook-{$eventId}-charge-failed",
            notes: $payment->failure_message,
        );

        return 'processed';
    }

    /**
     * @param  array<string, mixed>  $charge
     */
    private function handleChargeRefunded(string $eventId, array $charge): string
    {
        $chargeId = (string) ($charge['id'] ?? '');
        $intentId = (string) ($charge['payment_intent'] ?? '');

        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->when($chargeId !== '', fn ($q) => $q->where('stripe_charge_id', $chargeId))
            ->when($intentId !== '', fn ($q) => $q->orWhere('stripe_payment_intent_id', $intentId))
            ->first();

        if ($payment === null) {
            return 'ignored';
        }

        $amountRefunded = (int) ($charge['amount_refunded'] ?? $payment->amount_minor);
        $isFullRefund = $amountRefunded >= $payment->amount_minor;

        $payment->status = $isFullRefund ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded;
        $payment->save();

        $booking = $payment->booking;
        $booking->deposit_status = DepositStatus::Refunded;
        $booking->save();

        StripeRefund::query()
            ->where('payment_id', $payment->id)
            ->where('status', RefundStatus::Pending->value)
            ->update(['status' => RefundStatus::Succeeded->value]);

        $this->ledger->record(
            booking: $booking,
            entryType: LedgerEntryType::RefundSucceeded,
            direction: LedgerDirection::Debit,
            amountMinor: $amountRefunded,
            actorType: 'stripe_webhook',
            paymentId: $payment->id,
            stripeObjectType: 'charge',
            stripeObjectId: $chargeId !== '' ? $chargeId : $payment->stripe_charge_id,
            idempotencyKey: "webhook-{$eventId}-refund-succeeded",
        );

        return 'processed';
    }

    /**
     * @param  array<string, mixed>  $refundObj
     */
    private function handleRefundFailed(string $eventId, array $refundObj): string
    {
        $refundId = (string) ($refundObj['id'] ?? '');
        $intentId = (string) ($refundObj['payment_intent'] ?? '');

        /** @var StripeRefund|null $refund */
        $refund = StripeRefund::query()
            ->when($refundId !== '', fn ($q) => $q->where('stripe_refund_id', $refundId))
            ->first();

        if ($refund === null && $intentId !== '') {
            /** @var Payment|null $payment */
            $payment = Payment::query()->where('stripe_payment_intent_id', $intentId)->first();
            $refund = $payment !== null
                ? StripeRefund::query()->where('payment_id', $payment->id)->latest('id')->first()
                : null;
        }

        if ($refund === null) {
            return 'ignored';
        }

        $failureReason = isset($refundObj['failure_reason']) ? (string) $refundObj['failure_reason'] : 'Refund failed';
        $refund->status = RefundStatus::Failed;
        $refund->failure_message = substr($failureReason, 0, 255);
        $refund->save();

        $booking = $refund->booking;
        $booking->deposit_status = DepositStatus::RefundFailed;
        $booking->save();

        $this->ledger->record(
            booking: $booking,
            entryType: LedgerEntryType::RefundFailed,
            direction: LedgerDirection::Info,
            amountMinor: $refund->amount_minor,
            actorType: 'stripe_webhook',
            paymentId: $refund->payment_id,
            stripeObjectType: 'refund',
            stripeObjectId: $refundId !== '' ? $refundId : $refund->stripe_refund_id,
            idempotencyKey: "webhook-{$eventId}-refund-failed",
            notes: $failureReason,
        );

        return 'processed';
    }

    /**
     * @param  array<string, mixed>  $transferObj
     */
    private function handleTransferUpdated(string $eventId, array $transferObj, TransferStatus $status): string
    {
        $transferId = (string) ($transferObj['id'] ?? '');

        /** @var StripeTransfer|null $transfer */
        $transfer = StripeTransfer::query()->where('stripe_transfer_id', $transferId)->first();

        if ($transfer === null) {
            return 'ignored';
        }

        $transfer->status = $status;
        $transfer->save();

        $entryType = match ($status) {
            TransferStatus::Succeeded => LedgerEntryType::TransferSucceeded,
            TransferStatus::Reversed => LedgerEntryType::TransferReversed,
            default => LedgerEntryType::TransferFailed,
        };

        $this->ledger->record(
            booking: $transfer->booking,
            entryType: $entryType,
            direction: $status === TransferStatus::Succeeded ? LedgerDirection::Debit : LedgerDirection::Info,
            amountMinor: $transfer->amount_minor,
            actorType: 'stripe_webhook',
            paymentId: $transfer->payment_id,
            stripeObjectType: 'transfer',
            stripeObjectId: $transferId,
            idempotencyKey: "webhook-{$eventId}-transfer-{$status->value}",
        );

        return 'processed';
    }

    /**
     * @param  array<string, mixed>  $dispute
     */
    private function handleDisputeCreated(string $eventId, array $dispute): string
    {
        $chargeId = (string) ($dispute['charge'] ?? '');
        /** @var Payment|null $payment */
        $payment = Payment::query()->where('stripe_charge_id', $chargeId)->first();

        if ($payment === null) {
            return 'ignored';
        }

        $payment->status = PaymentStatus::Disputed;
        $payment->save();

        $booking = $payment->booking;
        $booking->deposit_status = DepositStatus::Disputed;
        $booking->save();

        $this->ledger->record(
            booking: $booking,
            entryType: LedgerEntryType::DisputeOpened,
            direction: LedgerDirection::Info,
            amountMinor: (int) ($dispute['amount'] ?? $payment->amount_minor),
            actorType: 'stripe_webhook',
            paymentId: $payment->id,
            stripeObjectType: 'dispute',
            stripeObjectId: isset($dispute['id']) ? (string) $dispute['id'] : null,
            idempotencyKey: "webhook-{$eventId}-dispute-opened",
            notes: isset($dispute['reason']) ? (string) $dispute['reason'] : null,
        );

        return 'processed';
    }

    /**
     * @param  array<string, mixed>  $dispute
     */
    private function handleDisputeClosed(string $eventId, array $dispute): string
    {
        $chargeId = (string) ($dispute['charge'] ?? '');
        /** @var Payment|null $payment */
        $payment = Payment::query()->where('stripe_charge_id', $chargeId)->first();

        if ($payment === null) {
            return 'ignored';
        }

        $won = ($dispute['status'] ?? '') === 'won';
        $entryType = $won ? LedgerEntryType::DisputeWon : LedgerEntryType::DisputeLost;

        $payment->status = $won ? PaymentStatus::Succeeded : PaymentStatus::DisputeLost;
        $payment->save();

        $booking = $payment->booking;
        $booking->deposit_status = $won ? DepositStatus::Paid : DepositStatus::DisputeLost;
        $booking->save();

        $this->ledger->record(
            booking: $booking,
            entryType: $entryType,
            direction: $won ? LedgerDirection::Info : LedgerDirection::Debit,
            amountMinor: (int) ($dispute['amount'] ?? $payment->amount_minor),
            actorType: 'stripe_webhook',
            paymentId: $payment->id,
            stripeObjectType: 'dispute',
            stripeObjectId: isset($dispute['id']) ? (string) $dispute['id'] : null,
            idempotencyKey: "webhook-{$eventId}-dispute-closed",
        );

        return 'processed';
    }

    /**
     * @param  array<string, mixed>  $account
     */
    private function handleAccountUpdated(array $account): string
    {
        $accountId = (string) ($account['id'] ?? '');
        /** @var Shop|null $shop */
        $shop = Shop::query()->where('stripe_account_id', $accountId)->first();

        if ($shop === null) {
            return 'ignored';
        }

        $chargesEnabled = (bool) ($account['charges_enabled'] ?? false);
        $payoutsEnabled = (bool) ($account['payouts_enabled'] ?? false);
        $requirements = is_array($account['requirements'] ?? null) ? $account['requirements'] : [];
        $currentlyDue = is_array($requirements['currently_due'] ?? null) ? $requirements['currently_due'] : [];
        $disabledReason = $requirements['disabled_reason'] ?? null;

        $shop->charges_enabled = $chargesEnabled;
        $shop->payouts_enabled = $payoutsEnabled;

        if ($chargesEnabled && $payoutsEnabled) {
            $shop->stripe_onboarding_status = StripeOnboardingStatus::Complete;
        } elseif ($disabledReason !== null) {
            $shop->stripe_onboarding_status = StripeOnboardingStatus::Restricted;
        } elseif ($currentlyDue !== []) {
            $shop->stripe_onboarding_status = StripeOnboardingStatus::Pending;
        }

        $shop->save();

        if ($chargesEnabled && $payoutsEnabled) {
            $pendingTransfers = StripeTransfer::query()
                ->where('shop_id', $shop->id)
                ->where('status', TransferStatus::Pending->value)
                ->where(function ($query): void {
                    $query->whereNull('scheduled_for')
                        ->orWhere('scheduled_for', '<=', now('UTC'));
                })
                ->get();

            foreach ($pendingTransfers as $transfer) {
                IssueDepositTransferJob::dispatch($transfer->booking_id, $transfer->reason)->afterCommit();
            }
        }

        return 'processed';
    }
}
