<?php

namespace Tests\Feature\Api\V1;

use App\Contracts\SmsSenderInterface;
use App\Contracts\StripeGatewayInterface;
use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\LedgerEntryType;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\StripeOnboardingStatus;
use App\Enums\TransferStatus;
use App\Jobs\IssueDepositRefundJob;
use App\Jobs\IssueDepositTransferJob;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\DepositLedgerEntry;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Shop;
use App\Models\StripeRefund;
use App\Models\User;
use App\Services\BookingService;
use App\Services\DepositService;
use App\Services\StripeGateway;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use LogicException;
use RuntimeException;
use Stripe\Exception\SignatureVerificationException;
use Tests\TestCase;

class StripeDepositsAndWebhooksTest extends TestCase
{
    use RefreshDatabase;

    private FakeStripeGateway $fakeStripe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeStripe = new FakeStripeGateway;
        $this->app->instance(StripeGatewayInterface::class, $this->fakeStripe);
        $this->app->instance(SmsSenderInterface::class, new class implements SmsSenderInterface
        {
            public function send(string $toE164, string $body): string
            {
                return 'SM_noop';
            }
        });
        config(['services.stripe.webhook_secret' => 'whsec_test_secret']);
    }

    public function test_payment_intent_is_created_on_platform_account_with_transfer_group_and_idempotency(): void
    {
        $client = User::factory()->client()->create();
        $shop = Shop::factory()->create(['currency_code' => 'USD']);
        $booking = Booking::factory()->pendingPayment()->create([
            'shop_id' => $shop->id,
            'client_user_id' => $client->id,
            'deposit_minor_snapshot' => 2000,
            'currency_code' => 'USD',
        ]);

        Sanctum::actingAs($client);

        $response = $this->postJson("/api/v1/bookings/{$booking->booking_ref}/payment-intent");

        $response->assertOk()
            ->assertJsonPath('payment_intent_id', 'pi_fake_1')
            ->assertJsonPath('amount_minor', 2000)
            ->assertJsonPath('currency_code', 'USD');

        $captured = $this->fakeStripe->paymentIntents[0];
        $this->assertSame('automatic', $captured['params']['capture_method']);
        $this->assertSame($booking->booking_ref, $captured['params']['transfer_group']);
        $this->assertSame("pi-booking-{$booking->booking_ref}-v1", $captured['idempotency_key']);
    }

    public function test_invalid_webhook_signature_returns_400_and_records_nothing(): void
    {
        $this->fakeStripe->rejectSignature = true;

        $this->postJson('/api/v1/webhooks/stripe/connect', ['id' => 'evt_bad'], [
            'Stripe-Signature' => 't=1,v1=invalid',
        ])->assertStatus(400);

        $this->assertDatabaseCount('stripe_webhook_events', 0);
    }

    public function test_duplicate_webhook_does_not_double_process_or_double_ledger(): void
    {
        $shop = Shop::factory()->create(['currency_code' => 'USD']);
        $booking = Booking::factory()->pendingPayment()->create([
            'shop_id' => $shop->id,
            'deposit_minor_snapshot' => 1500,
            'currency_code' => 'USD',
        ]);
        Payment::query()->create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => 'pi_dup_1',
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'status' => PaymentStatus::RequiresPayment,
            'idempotency_key' => 'idem-dup-1',
        ]);

        $payload = [
            'id' => 'evt_dup_1',
            'type' => 'payment_intent.succeeded',
            'data' => ['object' => ['id' => 'pi_dup_1', 'latest_charge' => 'ch_dup_1']],
        ];

        $this->postJson('/api/v1/webhooks/stripe/connect', $payload, ['Stripe-Signature' => 'valid'])
            ->assertOk()
            ->assertJsonPath('status', 'processed');

        $this->postJson('/api/v1/webhooks/stripe/connect', $payload, ['Stripe-Signature' => 'valid'])
            ->assertOk()
            ->assertJsonPath('status', 'duplicate');

        $booking->refresh();
        $this->assertSame(BookingStatus::Booked, $booking->status);
        $this->assertSame(DepositStatus::Paid, $booking->deposit_status);
        $this->assertSame(1, DepositLedgerEntry::query()->where('booking_id', $booking->id)->count());
    }

    public function test_cancel_complete_and_no_show_deposit_outcomes(): void
    {
        $owner = User::factory()->shopOwner()->create();
        $shop = Shop::factory()->for($owner, 'owner')->create([
            'stripe_account_id' => 'acct_barber_1',
            'stripe_onboarding_status' => StripeOnboardingStatus::Complete,
            'charges_enabled' => true,
            'payouts_enabled' => true,
        ]);
        $chair = Chair::factory()->for($shop)->create();
        $service = Service::factory()->for($shop)->create(['deposit_minor' => 1500]);
        $client = User::factory()->client()->create();
        $depositService = app(DepositService::class);

        // 1. Completed -> applied + transfer
        $bComplete = Booking::factory()->create([
            'shop_id' => $shop->id,
            'chair_id' => $chair->id,
            'service_id' => $service->id,
            'client_user_id' => $client->id,
            'deposit_minor_snapshot' => 1500,
            'status' => BookingStatus::Confirmed,
            'deposit_status' => DepositStatus::Paid,
        ]);
        Payment::query()->create([
            'booking_id' => $bComplete->id,
            'stripe_payment_intent_id' => 'pi_comp',
            'stripe_charge_id' => 'ch_comp',
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'status' => PaymentStatus::Succeeded,
            'idempotency_key' => 'idem-comp',
        ]);

        $transfer = $depositService->initiateTransfer($bComplete, 'completed');
        $this->assertNotNull($transfer);
        $this->assertSame(TransferStatus::Succeeded, $transfer->status);
        $this->assertSame(DepositStatus::Applied, $bComplete->fresh()->deposit_status);
        $this->assertSame('ch_comp', $this->fakeStripe->transfers[0]['params']['source_transaction']);
        $this->assertSame($bComplete->booking_ref, $this->fakeStripe->transfers[0]['params']['transfer_group']);

        // Calling again must NOT create a second transfer
        $depositService->initiateTransfer($bComplete, 'completed');
        $this->assertCount(1, $this->fakeStripe->transfers);

        // 2. No-show -> kept + transfer
        $bNoShow = Booking::factory()->create([
            'shop_id' => $shop->id,
            'chair_id' => $chair->id,
            'service_id' => $service->id,
            'client_user_id' => $client->id,
            'deposit_minor_snapshot' => 1500,
            'status' => BookingStatus::NoShow,
            'deposit_status' => DepositStatus::Paid,
        ]);
        Payment::query()->create([
            'booking_id' => $bNoShow->id,
            'stripe_payment_intent_id' => 'pi_noshow',
            'stripe_charge_id' => 'ch_noshow',
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'status' => PaymentStatus::Succeeded,
            'idempotency_key' => 'idem-noshow',
        ]);

        $nsTransfer = $depositService->initiateTransfer($bNoShow, 'no_show');
        $this->assertNotNull($nsTransfer);
        $this->assertSame(DepositStatus::Kept, $bNoShow->fresh()->deposit_status);
        $this->assertCount(2, $this->fakeStripe->transfers);

        // 3. Cancel -> full refund (and duplicate refund blocked)
        $bCancel = Booking::factory()->create([
            'shop_id' => $shop->id,
            'chair_id' => $chair->id,
            'service_id' => $service->id,
            'client_user_id' => $client->id,
            'deposit_minor_snapshot' => 1500,
            'status' => BookingStatus::Cancelled,
            'deposit_status' => DepositStatus::Paid,
        ]);
        Payment::query()->create([
            'booking_id' => $bCancel->id,
            'stripe_payment_intent_id' => 'pi_cancel',
            'stripe_charge_id' => 'ch_cancel',
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'status' => PaymentStatus::Succeeded,
            'idempotency_key' => 'idem-cancel',
        ]);

        $refund = $depositService->initiateRefund($bCancel, 'client_cancel');
        $this->assertNotNull($refund);
        $this->assertSame(RefundStatus::Succeeded, $refund->status);
        $this->assertSame(DepositStatus::Refunded, $bCancel->fresh()->deposit_status);

        $depositService->initiateRefund($bCancel, 'client_cancel');
        $this->assertCount(1, $this->fakeStripe->refunds);
    }

    public function test_api_cancel_and_complete_dispatch_deposit_jobs(): void
    {
        Queue::fake();

        $owner = User::factory()->shopOwner()->create();
        $shop = Shop::factory()->for($owner, 'owner')->create();
        $chair = Chair::factory()->for($shop)->create();
        $service = Service::factory()->for($shop)->create(['deposit_minor' => 1500]);
        $client = User::factory()->client()->create();

        $b1 = Booking::factory()->create([
            'shop_id' => $shop->id,
            'chair_id' => $chair->id,
            'service_id' => $service->id,
            'client_user_id' => $client->id,
            'deposit_minor_snapshot' => 1500,
            'status' => BookingStatus::Booked,
        ]);

        Sanctum::actingAs($client);
        $this->postJson("/api/v1/bookings/{$b1->booking_ref}/cancel")->assertOk();
        Queue::assertPushed(IssueDepositRefundJob::class, fn (IssueDepositRefundJob $job): bool => $job->bookingId === $b1->id && $job->reason === 'client_cancel');

        $b2 = Booking::factory()->create([
            'shop_id' => $shop->id,
            'chair_id' => $chair->id,
            'service_id' => $service->id,
            'client_user_id' => $client->id,
            'deposit_minor_snapshot' => 1500,
            'status' => BookingStatus::Confirmed,
        ]);

        Sanctum::actingAs($owner);
        $this->postJson("/api/v1/barber/bookings/{$b2->booking_ref}/complete")->assertOk();
        Queue::assertPushed(IssueDepositTransferJob::class, fn (IssueDepositTransferJob $job): bool => $job->bookingId === $b2->id && $job->outcome === 'completed');
    }

    public function test_late_payment_webhook_after_slot_taken_dispatches_full_refund(): void
    {
        Queue::fake();
        CarbonImmutable::setTestNow('2027-01-10T12:00:00Z');

        $shop = Shop::factory()->create(['timezone' => 'UTC', 'is_published' => true]);
        $chair = Chair::factory()->for($shop)->create();
        $service = Service::factory()->for($shop)->create(['duration_minutes' => 30, 'deposit_minor' => 1500]);
        $client1 = User::factory()->client()->create();
        $client2 = User::factory()->client()->create();

        $expired = Booking::factory()->create([
            'shop_id' => $shop->id,
            'chair_id' => $chair->id,
            'service_id' => $service->id,
            'client_user_id' => $client1->id,
            'starts_at' => '2027-01-11T10:00:00Z',
            'ends_at' => '2027-01-11T10:30:00Z',
            'status' => BookingStatus::Expired,
            'deposit_status' => DepositStatus::Pending,
            'deposit_minor_snapshot' => 1500,
        ]);
        Payment::query()->create([
            'booking_id' => $expired->id,
            'stripe_payment_intent_id' => 'pi_late_conflict',
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'status' => PaymentStatus::RequiresPayment,
            'idempotency_key' => 'idem-late-conflict',
        ]);

        // Another client books the freed slot
        app(BookingService::class);
        Booking::factory()->create([
            'shop_id' => $shop->id,
            'chair_id' => $chair->id,
            'service_id' => $service->id,
            'client_user_id' => $client2->id,
            'starts_at' => '2027-01-11T10:00:00Z',
            'ends_at' => '2027-01-11T10:30:00Z',
            'status' => BookingStatus::Booked,
        ]);

        $this->postJson('/api/v1/webhooks/stripe/connect', [
            'id' => 'evt_late_1',
            'type' => 'payment_intent.succeeded',
            'data' => ['object' => ['id' => 'pi_late_conflict', 'latest_charge' => 'ch_late_1']],
        ], ['Stripe-Signature' => 'valid'])->assertOk();

        $expired->refresh();
        $this->assertSame(BookingStatus::Expired, $expired->status);
        $this->assertSame(DepositStatus::RefundPending, $expired->deposit_status);
        Queue::assertPushed(IssueDepositRefundJob::class, fn (IssueDepositRefundJob $job): bool => $job->bookingId === $expired->id && $job->reason === 'late_payment_conflict');

        CarbonImmutable::setTestNow();
    }

    public function test_failed_refund_disputes_and_incomplete_onboarding_are_handled(): void
    {
        $shop = Shop::factory()->create([
            'stripe_account_id' => 'acct_incomplete',
            'stripe_onboarding_status' => StripeOnboardingStatus::Pending,
            'charges_enabled' => false,
            'payouts_enabled' => false,
        ]);
        $booking = Booking::factory()->create([
            'shop_id' => $shop->id,
            'deposit_minor_snapshot' => 1500,
            'status' => BookingStatus::Completed,
            'deposit_status' => DepositStatus::Paid,
        ]);
        $payment = Payment::query()->create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => 'pi_edge',
            'stripe_charge_id' => 'ch_edge',
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'status' => PaymentStatus::Succeeded,
            'idempotency_key' => 'idem-edge',
        ]);

        // Incomplete onboarding parks transfer as pending without calling Stripe
        $transfer = app(DepositService::class)->initiateTransfer($booking, 'completed');
        $this->assertNotNull($transfer);
        $this->assertSame(TransferStatus::Pending, $transfer->status);
        $this->assertCount(0, $this->fakeStripe->transfers);

        // Refund failed webhook
        StripeRefund::query()->create([
            'booking_id' => $booking->id,
            'payment_id' => $payment->id,
            'stripe_refund_id' => 're_fail_1',
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'reason' => 'client_cancel',
            'status' => RefundStatus::Pending,
            'idempotency_key' => 'idem-re-fail',
        ]);

        $this->postJson('/api/v1/webhooks/stripe/connect', [
            'id' => 'evt_re_fail',
            'type' => 'refund.failed',
            'data' => ['object' => ['id' => 're_fail_1', 'failure_reason' => 'expired_card']],
        ], ['Stripe-Signature' => 'valid'])->assertOk();

        $this->assertSame(DepositStatus::RefundFailed, $booking->fresh()->deposit_status);
        $this->assertDatabaseHas('deposit_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => LedgerEntryType::RefundFailed->value,
        ]);

        // Dispute opened -> closed (lost)
        $this->postJson('/api/v1/webhooks/stripe/connect', [
            'id' => 'evt_disp_1',
            'type' => 'charge.dispute.created',
            'data' => ['object' => ['id' => 'dp_1', 'charge' => 'ch_edge', 'amount' => 1500, 'reason' => 'fraudulent']],
        ], ['Stripe-Signature' => 'valid'])->assertOk();
        $this->assertSame(DepositStatus::Disputed, $booking->fresh()->deposit_status);

        $this->postJson('/api/v1/webhooks/stripe/connect', [
            'id' => 'evt_disp_2',
            'type' => 'charge.dispute.closed',
            'data' => ['object' => ['id' => 'dp_1', 'charge' => 'ch_edge', 'amount' => 1500, 'status' => 'lost']],
        ], ['Stripe-Signature' => 'valid'])->assertOk();
        $this->assertSame(DepositStatus::DisputeLost, $booking->fresh()->deposit_status);

        // account.updated marks onboarding complete
        $this->postJson('/api/v1/webhooks/stripe/connect', [
            'id' => 'evt_acct_1',
            'type' => 'account.updated',
            'data' => ['object' => ['id' => 'acct_incomplete', 'charges_enabled' => true, 'payouts_enabled' => true]],
        ], ['Stripe-Signature' => 'valid'])->assertOk();

        $shop->refresh();
        $this->assertSame(StripeOnboardingStatus::Complete, $shop->stripe_onboarding_status);
        $this->assertTrue($shop->payouts_enabled);
    }

    public function test_deposit_ledger_is_append_only(): void
    {
        $booking = Booking::factory()->create();
        $entry = DepositLedgerEntry::query()->create([
            'booking_id' => $booking->id,
            'shop_id' => $booking->shop_id,
            'entry_type' => LedgerEntryType::ChargeSucceeded,
            'direction' => 'credit',
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'actor_type' => 'stripe_webhook',
            'created_at' => now('UTC'),
        ]);

        try {
            $entry->update(['amount_minor' => 1]);
            $this->fail('Expected LogicException on ledger update.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        $this->expectException(LogicException::class);
        $entry->delete();
    }

    public function test_stripe_gateway_blocks_live_secret_keys_in_mvp(): void
    {
        config(['services.stripe.secret' => 'sk_live_forbidden']);
        $gateway = new StripeGateway;

        $this->expectException(RuntimeException::class);
        $gateway->createPaymentIntent(['amount' => 100, 'currency' => 'usd'], 'idem-live-block');
    }
}

class FakeStripeGateway implements StripeGatewayInterface
{
    /** @var list<array{params: array<string, mixed>, idempotency_key: string}> */
    public array $paymentIntents = [];

    /** @var list<array{params: array<string, mixed>, idempotency_key: string}> */
    public array $refunds = [];

    /** @var list<array{params: array<string, mixed>, idempotency_key: string}> */
    public array $transfers = [];

    public bool $rejectSignature = false;

    public function createPaymentIntent(array $params, string $idempotencyKey): array
    {
        $this->paymentIntents[] = ['params' => $params, 'idempotency_key' => $idempotencyKey];
        $id = 'pi_fake_'.count($this->paymentIntents);

        return ['id' => $id, 'client_secret' => "{$id}_secret", 'status' => 'requires_payment_method'];
    }

    public function createRefund(array $params, string $idempotencyKey): array
    {
        $this->refunds[] = ['params' => $params, 'idempotency_key' => $idempotencyKey];

        return ['id' => 're_fake_'.count($this->refunds), 'status' => 'succeeded', 'failure_reason' => null];
    }

    public function createTransfer(array $params, string $idempotencyKey): array
    {
        $this->transfers[] = ['params' => $params, 'idempotency_key' => $idempotencyKey];

        return ['id' => 'tr_fake_'.count($this->transfers)];
    }

    public function createExpressAccount(array $params, string $idempotencyKey): array
    {
        return ['id' => 'acct_fake_1'];
    }

    public function createAccountLink(string $accountId, string $returnUrl, string $refreshUrl): array
    {
        return ['url' => 'https://connect.stripe.com/setup/e/fake'];
    }

    public function constructWebhookEvent(string $rawPayload, string $signatureHeader, string $secret): array
    {
        if ($this->rejectSignature) {
            throw SignatureVerificationException::factory('Invalid signature', $rawPayload, $signatureHeader);
        }

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($rawPayload, true, 512, JSON_THROW_ON_ERROR);

        return $decoded;
    }
}
