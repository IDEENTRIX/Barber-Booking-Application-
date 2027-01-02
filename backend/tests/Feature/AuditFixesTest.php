<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\LedgerEntryType;
use App\Enums\PaymentStatus;
use App\Enums\StripeOnboardingStatus;
use App\Enums\TransferStatus;
use App\Jobs\IssueDepositTransferJob;
use App\Jobs\SendBookingNotificationJob;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Shop;
use App\Models\StripeTransfer;
use App\Models\StripeWebhookEvent;
use App\Models\User;
use App\Services\StripeWebhookService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unpaid_shop_is_blocked_when_subscription_enforcement_is_on(): void
    {
        config(['barberflow.subscriptions.enforce_active' => true]);

        $owner = User::factory()->shopOwner()->create();
        $client = User::factory()->client()->create();
        $shop = Shop::factory()->create(['owner_id' => $owner->id, 'is_published' => true, 'timezone' => 'UTC']);
        for ($d = 0; $d <= 6; $d++) {
            $shop->hours()->create(['day_of_week' => $d, 'is_closed' => false, 'open_time' => '08:00:00', 'close_time' => '20:00:00']);
        }
        $chair = Chair::factory()->create(['shop_id' => $shop->id, 'is_active' => true]);
        $service = Service::factory()->create(['shop_id' => $shop->id, 'duration_minutes' => 30, 'is_active' => true]);

        $this->assertFalse($shop->canAcceptOnlineBookings());

        Sanctum::actingAs($client);
        $this->postJson('/api/v1/bookings', [
            'shop_id' => $shop->id,
            'chair_id' => $chair->id,
            'service_id' => $service->id,
            'starts_at' => CarbonImmutable::now('UTC')->addDay()->setTime(14, 0)->toIso8601ZuluString(),
        ])->assertStatus(409);
    }

    public function test_lost_dispute_uses_dispute_lost_status_and_transfer_reversed_ledger(): void
    {
        $booking = Booking::factory()->create(['deposit_minor_snapshot' => 1500, 'deposit_status' => DepositStatus::Paid]);
        $payment = Payment::query()->create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => 'pi_disp_1',
            'stripe_charge_id' => 'ch_disp_1',
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'status' => PaymentStatus::Succeeded,
            'idempotency_key' => 'pi-disp-1',
        ]);
        $transfer = StripeTransfer::query()->create([
            'booking_id' => $booking->id,
            'shop_id' => $booking->shop_id,
            'payment_id' => $payment->id,
            'stripe_transfer_id' => 'tr_rev_1',
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'reason' => 'completed',
            'status' => TransferStatus::Succeeded,
            'idempotency_key' => 'tr-rev-1',
        ]);

        $service = app(StripeWebhookService::class);
        $service->handle([
            'id' => 'evt_disp_lost_1',
            'type' => 'charge.dispute.closed',
            'data' => ['object' => ['id' => 'dp_1', 'charge' => 'ch_disp_1', 'status' => 'lost', 'amount' => 1500]],
        ]);
        $service->handle([
            'id' => 'evt_tr_rev_1',
            'type' => 'transfer.reversed',
            'data' => ['object' => ['id' => 'tr_rev_1']],
        ]);

        $this->assertSame(PaymentStatus::DisputeLost, $payment->fresh()->status);
        $this->assertSame(DepositStatus::DisputeLost, $booking->fresh()->deposit_status);
        $this->assertSame(TransferStatus::Reversed, $transfer->fresh()->status);
        $this->assertDatabaseHas('deposit_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => LedgerEntryType::TransferReversed->value,
        ]);

        // Client payments summary must NOT count lost dispute as refunded
        Sanctum::actingAs($booking->client);
        $this->getJson('/api/v1/payments')
            ->assertOk()
            ->assertJsonPath('summary.total_paid_minor', 1500)
            ->assertJsonPath('summary.total_refunded_minor', 0);
    }

    public function test_completing_stripe_onboarding_dispatches_pending_non_held_transfers(): void
    {
        Queue::fake();

        $shop = Shop::factory()->create([
            'stripe_account_id' => 'acct_retry_1',
            'stripe_onboarding_status' => StripeOnboardingStatus::Pending,
            'charges_enabled' => false,
            'payouts_enabled' => false,
        ]);
        $dueBooking = Booking::factory()->create(['shop_id' => $shop->id]);
        $heldBooking = Booking::factory()->create(['shop_id' => $shop->id, 'status' => BookingStatus::NoShow]);

        $duePayment = Payment::query()->create([
            'booking_id' => $dueBooking->id,
            'stripe_payment_intent_id' => 'pi_due_1',
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'status' => PaymentStatus::Succeeded,
            'idempotency_key' => 'pi-due-1',
        ]);
        $heldPayment = Payment::query()->create([
            'booking_id' => $heldBooking->id,
            'stripe_payment_intent_id' => 'pi_held_1',
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'status' => PaymentStatus::Succeeded,
            'idempotency_key' => 'pi-held-1',
        ]);

        StripeTransfer::query()->create([
            'booking_id' => $dueBooking->id,
            'shop_id' => $shop->id,
            'payment_id' => $duePayment->id,
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'reason' => 'completed',
            'status' => TransferStatus::Pending,
            'scheduled_for' => null,
            'idempotency_key' => 'tr-due-1',
        ]);
        StripeTransfer::query()->create([
            'booking_id' => $heldBooking->id,
            'shop_id' => $shop->id,
            'payment_id' => $heldPayment->id,
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'reason' => 'no_show',
            'status' => TransferStatus::Pending,
            'scheduled_for' => now('UTC')->addHours(20),
            'idempotency_key' => 'tr-held-1',
        ]);

        app(StripeWebhookService::class)->handle([
            'id' => 'evt_acct_ready_1',
            'type' => 'account.updated',
            'data' => ['object' => ['id' => 'acct_retry_1', 'charges_enabled' => true, 'payouts_enabled' => true]],
        ]);

        Queue::assertPushed(IssueDepositTransferJob::class, fn (IssueDepositTransferJob $j): bool => $j->bookingId === $dueBooking->id);
        Queue::assertNotPushed(IssueDepositTransferJob::class, fn (IssueDepositTransferJob $j): bool => $j->bookingId === $heldBooking->id);
    }

    public function test_pending_payment_resume_page_and_shop_owner_deletion_guard(): void
    {
        $owner = User::factory()->shopOwner()->create(['password' => 'OwnerPass123!']);
        $shop = Shop::factory()->create(['owner_id' => $owner->id]);
        $client = User::factory()->client()->create();
        $pending = Booking::factory()->pendingPayment()->create([
            'shop_id' => $shop->id,
            'client_user_id' => $client->id,
            'deposit_minor_snapshot' => 1500,
        ]);

        // My Bookings shows Complete Payment link and resume page renders cleanly
        $this->actingAs($client, 'web')
            ->get('/my-bookings')
            ->assertOk()
            ->assertSee('Complete Payment', false);

        $this->actingAs($client, 'web')
            ->get("/my-bookings/{$pending->booking_ref}/pay")
            ->assertOk()
            ->assertSee('Complete Your Deposit', false);

        // Shop owner cannot self-delete while future active bookings exist
        Sanctum::actingAs($owner);
        $this->deleteJson('/api/v1/me', ['current_password' => 'OwnerPass123!'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['account']);
    }

    public function test_webhook_prune_command_and_review_account_provisioning_and_sms_backoff(): void
    {
        $oldEvent = StripeWebhookEvent::query()->create([
            'stripe_event_id' => 'evt_old_1',
            'event_type' => 'payment_intent.succeeded',
            'source' => 'connect',
            'payload' => ['id' => 'evt_old_1', 'email' => 'secret@example.com'],
            'status' => 'processed',
            'received_at' => now('UTC')->subDays(120),
        ]);

        $this->artisan('stripe:prune-webhook-payloads --days=90')->assertExitCode(0);
        $this->assertTrue((bool) ($oldEvent->fresh()->payload['redacted'] ?? false));
        $this->assertArrayNotHasKey('email', $oldEvent->fresh()->payload);

        // Review provisioning fails without explicit passwords
        config(['barberflow.review_accounts.client_password' => '', 'barberflow.review_accounts.barber_password' => '']);
        $this->artisan('app:provision-review-accounts')->assertExitCode(1);

        // Succeeds with explicit passwords
        config(['barberflow.review_accounts.client_password' => 'RevClient123!', 'barberflow.review_accounts.barber_password' => 'RevBarber123!']);
        $this->artisan('app:provision-review-accounts')->assertExitCode(0);
        $this->assertDatabaseHas('users', ['email' => 'review-client@barberbook.app']);

        // SMS job has exponential backoff
        $job = new SendBookingNotificationJob(1);
        $this->assertSame([30, 120, 600], $job->backoff);
    }

    public function test_client_bookings_and_payments_still_render_after_shop_and_chair_soft_delete(): void
    {
        $client = User::factory()->client()->create();
        $shop = Shop::factory()->create(['name' => 'Closed Shop']);
        $chair = Chair::factory()->create(['shop_id' => $shop->id, 'display_name' => 'Chair X']);
        $booking = Booking::factory()->create([
            'shop_id' => $shop->id,
            'chair_id' => $chair->id,
            'client_user_id' => $client->id,
            'deposit_minor_snapshot' => 1500,
        ]);
        Payment::query()->create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => 'pi_deleted_shop_1',
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'status' => PaymentStatus::Refunded,
            'idempotency_key' => 'pi-deleted-shop-1',
        ]);

        $chair->delete();
        $shop->delete();

        $this->actingAs($client, 'web')
            ->get('/my-bookings')
            ->assertOk()
            ->assertSee('Closed Shop', false)
            ->assertSee('Chair X', false);

        $this->actingAs($client, 'web')
            ->get('/payments')
            ->assertOk()
            ->assertSee('Closed Shop', false);

        Sanctum::actingAs($client);
        $this->getJson('/api/v1/payments')
            ->assertOk()
            ->assertJsonPath('data.0.shop_name', 'Closed Shop');
    }
}
