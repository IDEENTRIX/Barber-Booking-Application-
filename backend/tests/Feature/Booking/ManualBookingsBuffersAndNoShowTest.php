<?php

namespace Tests\Feature\Booking;

use App\Contracts\SmsSenderInterface;
use App\Contracts\StripeGatewayInterface;
use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\LedgerEntryType;
use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\PaymentStatus;
use App\Enums\StripeOnboardingStatus;
use App\Enums\TransferStatus;
use App\Jobs\IssueDepositTransferJob;
use App\Jobs\SendBookingNotificationJob;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\PlatformAuditLog;
use App\Models\Service;
use App\Models\Shop;
use App\Models\SmsOptOut;
use App\Models\User;
use App\Services\DepositService;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ManualBookingsBuffersAndNoShowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $client;

    private Shop $shop;

    private Chair $chair;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-06-10 12:00:00', 'UTC'));

        $this->owner = User::factory()->shopOwner()->create(['phone_e164' => '+15550001111']);
        $this->client = User::factory()->client()->create(['phone_e164' => '+15550002222', 'sms_opt_in' => true]);

        $this->shop = Shop::factory()->create([
            'owner_id' => $this->owner->id,
            'timezone' => 'America/New_York',
            'currency_code' => 'USD',
            'is_published' => true,
            'buffer_minutes' => 0,
            'min_notice_minutes' => 0,
            'max_advance_days' => 60,
            'no_show_grace_minutes' => 10,
            'stripe_account_id' => 'acct_test_123',
            'stripe_onboarding_status' => StripeOnboardingStatus::Complete,
            'charges_enabled' => true,
            'payouts_enabled' => true,
        ]);

        for ($d = 0; $d <= 6; $d++) {
            $this->shop->hours()->create([
                'day_of_week' => $d,
                'is_closed' => false,
                'open_time' => '08:00:00',
                'close_time' => '20:00:00',
            ]);
        }

        $this->chair = Chair::factory()->create(['shop_id' => $this->shop->id, 'is_active' => true]);
        $this->service = Service::factory()->create([
            'shop_id' => $this->shop->id,
            'name' => 'Skin Fade',
            'duration_minutes' => 30,
            'price_minor' => 4500,
            'deposit_minor' => 1500,
            'is_active' => true,
        ]);
    }

    public function test_manual_booking_defaults_to_no_deposit_and_respects_sms_consent(): void
    {
        Queue::fake();
        Sanctum::actingAs($this->owner);

        // No phone, no email, no consent
        $noPhone = $this->postJson('/api/v1/barber/bookings/manual', [
            'chair_id' => $this->chair->id,
            'service_id' => $this->service->id,
            'starts_at' => '2027-06-11T15:00:00Z',
            'client_name' => 'Walk-in Ray',
        ])->assertCreated();

        $noPhone->assertJsonPath('data.source', 'manual')
            ->assertJsonPath('data.status', BookingStatus::Booked->value)
            ->assertJsonPath('data.deposit_minor', 0)
            ->assertJsonPath('data.deposit_status', DepositStatus::None->value)
            ->assertJsonPath('data.sms_consent_given', false);

        $rayBooking = Booking::query()->where('booking_ref', $noPhone->json('data.booking_ref'))->firstOrFail();
        $this->assertNull($rayBooking->client_user_id);
        $this->assertNull($rayBooking->client_email_snapshot);
        $this->assertDatabaseMissing('notification_logs', [
            'booking_id' => $rayBooking->id,
            'notification_type' => NotificationType::BookingConfirmedClient->value,
        ]);

        // Phone provided WITHOUT consent -> no client SMS log
        $noConsent = $this->postJson('/api/v1/barber/bookings/manual', [
            'chair_id' => $this->chair->id,
            'service_id' => $this->service->id,
            'starts_at' => '2027-06-11T16:00:00Z',
            'client_name' => 'Call-in Mia',
            'client_phone' => '8887779990',
        ])->assertCreated();

        $miaBooking = Booking::query()->where('booking_ref', $noConsent->json('data.booking_ref'))->firstOrFail();
        $this->assertSame('+18887779990', $miaBooking->client_phone_snapshot);
        $this->assertFalse($miaBooking->sms_consent_given);
        $this->assertDatabaseMissing('notification_logs', [
            'booking_id' => $miaBooking->id,
            'notification_type' => NotificationType::BookingConfirmedClient->value,
            'channel' => NotificationChannel::Sms->value,
        ]);

        // Phone provided WITH consent -> client SMS queued
        $withConsent = $this->postJson('/api/v1/barber/bookings/manual', [
            'chair_id' => $this->chair->id,
            'service_id' => $this->service->id,
            'starts_at' => '2027-06-11T17:00:00Z',
            'client_name' => 'Consented Leo',
            'client_phone' => '+15551230000',
            'sms_consent_given' => true,
        ])->assertCreated();

        $leoBooking = Booking::query()->where('booking_ref', $withConsent->json('data.booking_ref'))->firstOrFail();
        $this->assertTrue($leoBooking->sms_consent_given);
        $this->assertDatabaseHas('notification_logs', [
            'booking_id' => $leoBooking->id,
            'notification_type' => NotificationType::BookingConfirmedClient->value,
            'channel' => NotificationChannel::Sms->value,
        ]);

        // Even with consent flag, global SMS opt-out still blocks sending
        SmsOptOut::query()->create(['phone_e164' => '+15551230000', 'source' => 'twilio_stop', 'opted_out_at' => now('UTC')]);
        $log = NotificationLog::query()
            ->where('booking_id', $leoBooking->id)
            ->where('notification_type', NotificationType::BookingConfirmedClient->value)
            ->where('channel', NotificationChannel::Sms->value)
            ->firstOrFail();

        $smsSpy = new class implements SmsSenderInterface
        {
            public int $sent = 0;

            public function send(string $toE164, string $body): string
            {
                $this->sent++;

                return 'SM_TEST';
            }
        };
        Mail::fake();
        (new SendBookingNotificationJob($log->id))->handle($smsSpy);
        $this->assertSame(0, $smsSpy->sent);
        $this->assertSame(NotificationStatus::SkippedOptedOut, $log->fresh()->status);
    }

    public function test_manual_and_online_bookings_clash_protection(): void
    {
        Queue::fake();

        // Client books 15:00-15:30 UTC
        Sanctum::actingAs($this->client);
        $this->postJson('/api/v1/bookings', [
            'shop_id' => $this->shop->id,
            'chair_id' => $this->chair->id,
            'service_id' => $this->service->id,
            'starts_at' => '2027-06-11T15:00:00Z',
        ])->assertCreated();

        // Barber manual booking overlapping 15:15 UTC rejected with 409
        Sanctum::actingAs($this->owner);
        $this->postJson('/api/v1/barber/bookings/manual', [
            'chair_id' => $this->chair->id,
            'service_id' => $this->service->id,
            'starts_at' => '2027-06-11T15:15:00Z',
            'client_name' => 'Overlap Walk-in',
        ])->assertStatus(409);

        // Barber manual booking at 17:00-17:30 UTC succeeds
        $this->postJson('/api/v1/barber/bookings/manual', [
            'chair_id' => $this->chair->id,
            'service_id' => $this->service->id,
            'starts_at' => '2027-06-11T17:00:00Z',
            'client_name' => 'Valid Walk-in',
        ])->assertCreated();

        // Online booking overlapping manual booking rejected with 409
        Sanctum::actingAs($this->client);
        $this->postJson('/api/v1/bookings', [
            'shop_id' => $this->shop->id,
            'chair_id' => $this->chair->id,
            'service_id' => $this->service->id,
            'starts_at' => '2027-06-11T17:15:00Z',
        ])->assertStatus(409);
    }

    public function test_buffer_blocks_chair_time_and_stays_hidden_from_clients(): void
    {
        $this->shop->buffer_minutes = 15;
        $this->shop->save();

        // Client books 14:00Z -> service 14:00-14:30Z, blocked until 14:45Z
        Sanctum::actingAs($this->client);
        $created = $this->postJson('/api/v1/bookings', [
            'shop_id' => $this->shop->id,
            'chair_id' => $this->chair->id,
            'service_id' => $this->service->id,
            'starts_at' => '2027-06-11T14:00:00Z',
        ])->assertCreated();

        $created->assertJsonPath('data.ends_at', '2027-06-11T14:30:00Z')
            ->assertJsonMissingPath('data.blocked_ends_at')
            ->assertJsonMissingPath('data.buffer_minutes_snapshot');

        // Availability omits 14:30Z (inside clean-up buffer) and includes 14:45Z
        $avail = $this->getJson("/api/v1/shops/{$this->shop->slug}/availability?service_id={$this->service->id}&date=2027-06-11")
            ->assertOk();
        $starts = collect($avail->json('slots'))->pluck('starts_at')->all();
        $this->assertNotContains('2027-06-11T14:30:00Z', $starts);
        $this->assertContains('2027-06-11T14:45:00Z', $starts);

        // Booking at 14:30Z clashes with buffer
        $this->postJson('/api/v1/bookings', [
            'shop_id' => $this->shop->id,
            'chair_id' => $this->chair->id,
            'service_id' => $this->service->id,
            'starts_at' => '2027-06-11T14:30:00Z',
        ])->assertStatus(409);

        // Barber projection DOES expose blocked_ends_at and buffer snapshot
        $ref = $created->json('data.booking_ref');
        Sanctum::actingAs($this->owner);
        $this->getJson("/api/v1/barber/bookings/{$ref}")
            ->assertOk()
            ->assertJsonPath('data.buffer_minutes_snapshot', 15)
            ->assertJsonPath('data.blocked_ends_at', '2027-06-11T14:45:00Z');
    }

    public function test_min_notice_and_max_advance_days_and_policy_audit_log(): void
    {
        Sanctum::actingAs($this->owner);
        $this->patchJson('/api/v1/barber/shop', [
            'buffer_minutes' => 10,
            'min_notice_minutes' => 180,
            'max_advance_days' => 3,
            'no_show_grace_minutes' => 15,
        ])->assertOk();

        $audit = PlatformAuditLog::query()->where('action', 'shop_policy_updated')->firstOrFail();
        $this->assertSame($this->owner->id, $audit->admin_user_id);
        $this->assertSame(0, $audit->metadata['before']['min_notice_minutes']);
        $this->assertSame(180, $audit->metadata['after']['min_notice_minutes']);
        $this->assertSame(15, $audit->metadata['after']['no_show_grace_minutes']);

        // Now is 2027-06-10 12:00Z -> 13:00Z is inside 180m notice window
        Sanctum::actingAs($this->client);
        $this->postJson('/api/v1/bookings', [
            'shop_id' => $this->shop->id,
            'chair_id' => $this->chair->id,
            'service_id' => $this->service->id,
            'starts_at' => '2027-06-10T13:00:00Z',
        ])->assertStatus(409);

        // 2027-06-15 is beyond 3-day window
        $this->postJson('/api/v1/bookings', [
            'shop_id' => $this->shop->id,
            'chair_id' => $this->chair->id,
            'service_id' => $this->service->id,
            'starts_at' => '2027-06-15T15:00:00Z',
        ])->assertStatus(409);
    }

    public function test_no_show_grace_period_delayed_transfer_and_undo_before_transfer(): void
    {
        Queue::fake();
        $stripeSpy = $this->bindFakeStripe();

        $booking = $this->createPaidBooking('2027-06-10 14:00:00', BookingStatus::Confirmed);
        Sanctum::actingAs($this->owner);

        // 5 minutes after start (< 10m grace) -> blocked
        $this->travelTo(CarbonImmutable::parse('2027-06-10 14:05:00', 'UTC'));
        $this->postJson("/api/v1/barber/bookings/{$booking->booking_ref}/no-show")
            ->assertStatus(422);

        // 10 minutes after start (grace met) -> succeeds with 24h transfer hold
        $this->travelTo(CarbonImmutable::parse('2027-06-10 14:10:00', 'UTC'));
        $res = $this->postJson("/api/v1/barber/bookings/{$booking->booking_ref}/no-show")
            ->assertOk()
            ->assertJsonPath('data.status', BookingStatus::NoShow->value)
            ->assertJsonPath('data.can_undo_no_show', true);

        $dueAt = $res->json('data.no_show_transfer_due_at');
        $this->assertNotNull($dueAt);
        $this->assertSame(0, $stripeSpy->transferCalls, 'Transfer must be delayed 24h, not sent immediately');
        $this->assertDatabaseHas('stripe_transfers', [
            'booking_id' => $booking->id,
            'reason' => 'no_show',
            'status' => TransferStatus::Pending->value,
        ]);
        $this->assertDatabaseHas('deposit_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => LedgerEntryType::NoShowTransferScheduled->value,
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'booking_id' => $booking->id,
            'notification_type' => NotificationType::BookingNoShowClient->value,
        ]);

        // Undo before transfer executes -> restores Confirmed, deposit Paid, cancels transfer, logs audit
        $this->travelTo(CarbonImmutable::parse('2027-06-10 18:00:00', 'UTC'));
        $this->postJson("/api/v1/barber/bookings/{$booking->booking_ref}/undo-no-show", [
            'reason' => 'Client arrived late and was served',
        ])->assertOk()
            ->assertJsonPath('data.status', BookingStatus::Confirmed->value)
            ->assertJsonPath('data.deposit_status', DepositStatus::Paid->value)
            ->assertJsonPath('data.can_undo_no_show', false);

        $this->assertDatabaseHas('stripe_transfers', [
            'booking_id' => $booking->id,
            'reason' => 'no_show',
            'status' => TransferStatus::Cancelled->value,
            'cancelled_by_user_id' => $this->owner->id,
        ]);
        $this->assertDatabaseHas('deposit_ledger_entries', [
            'booking_id' => $booking->id,
            'entry_type' => LedgerEntryType::NoShowReversed->value,
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'booking_id' => $booking->id,
            'notification_type' => NotificationType::NoShowReversedClient->value,
        ]);

        // Running the delayed job later must be a no-op
        $this->travelTo(CarbonImmutable::parse('2027-06-12 15:00:00', 'UTC'));
        (new IssueDepositTransferJob($booking->id, 'no_show'))->handle(app(DepositService::class));
        $this->assertSame(0, $stripeSpy->transferCalls);
    }

    public function test_undo_no_show_after_transfer_succeeded_is_rejected(): void
    {
        Queue::fake();
        $stripeSpy = $this->bindFakeStripe();

        $booking = $this->createPaidBooking('2027-06-10 14:00:00', BookingStatus::Booked);
        Sanctum::actingAs($this->owner);

        $this->travelTo(CarbonImmutable::parse('2027-06-10 14:15:00', 'UTC'));
        $this->postJson("/api/v1/barber/bookings/{$booking->booking_ref}/no-show")->assertOk();

        // Advance past 24h and process due transfers
        $this->travelTo(CarbonImmutable::parse('2027-06-11 15:00:00', 'UTC'));
        $this->artisan('deposits:process-due-transfers')->assertExitCode(0);
        $this->assertSame(1, $stripeSpy->transferCalls);
        $this->assertDatabaseHas('stripe_transfers', [
            'booking_id' => $booking->id,
            'reason' => 'no_show',
            'status' => TransferStatus::Succeeded->value,
        ]);

        // Undo after transfer settled is rejected
        $this->postJson("/api/v1/barber/bookings/{$booking->booking_ref}/undo-no-show")
            ->assertStatus(422);
    }

    public function test_undo_no_show_fails_if_slot_was_rebooked(): void
    {
        Queue::fake();
        $booking = $this->createPaidBooking('2027-06-10 14:00:00', BookingStatus::Booked);
        Sanctum::actingAs($this->owner);

        $this->travelTo(CarbonImmutable::parse('2027-06-10 14:15:00', 'UTC'));
        $this->postJson("/api/v1/barber/bookings/{$booking->booking_ref}/no-show")->assertOk();

        // Another booking takes the freed chair slot
        $this->createPaidBooking('2027-06-10 14:00:00', BookingStatus::Booked);

        $this->postJson("/api/v1/barber/bookings/{$booking->booking_ref}/undo-no-show")
            ->assertStatus(409);
    }

    public function test_postgres_exclusion_constraint_blocks_buffer_overlap(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requires PostgreSQL btree_gist exclusion constraint.');
        }

        $first = Booking::factory()->create([
            'shop_id' => $this->shop->id,
            'chair_id' => $this->chair->id,
            'service_id' => $this->service->id,
            'starts_at' => CarbonImmutable::parse('2027-06-12 14:00:00', 'UTC'),
            'ends_at' => CarbonImmutable::parse('2027-06-12 14:30:00', 'UTC'),
            'blocked_ends_at' => CarbonImmutable::parse('2027-06-12 14:45:00', 'UTC'),
            'buffer_minutes_snapshot' => 15,
            'status' => BookingStatus::Booked,
        ]);
        $this->assertNotNull($first->id);

        $this->expectException(QueryException::class);

        // Starts at 14:30Z (after service ends_at, inside buffer blocked_ends_at!)
        Booking::factory()->create([
            'shop_id' => $this->shop->id,
            'chair_id' => $this->chair->id,
            'service_id' => $this->service->id,
            'starts_at' => CarbonImmutable::parse('2027-06-12 14:30:00', 'UTC'),
            'ends_at' => CarbonImmutable::parse('2027-06-12 15:00:00', 'UTC'),
            'blocked_ends_at' => CarbonImmutable::parse('2027-06-12 15:15:00', 'UTC'),
            'buffer_minutes_snapshot' => 15,
            'status' => BookingStatus::Booked,
        ]);
    }

    private function createPaidBooking(string $startsAtUtc, BookingStatus $status): Booking
    {
        $start = CarbonImmutable::parse($startsAtUtc, 'UTC');
        $booking = Booking::factory()->create([
            'shop_id' => $this->shop->id,
            'chair_id' => $this->chair->id,
            'client_user_id' => $this->client->id,
            'service_id' => $this->service->id,
            'starts_at' => $start,
            'ends_at' => $start->addMinutes(30),
            'blocked_ends_at' => $start->addMinutes(30),
            'duration_minutes_snapshot' => 30,
            'deposit_minor_snapshot' => 1500,
            'status' => $status,
            'deposit_status' => DepositStatus::Paid,
            'client_phone_snapshot' => $this->client->phone_e164,
            'client_email_snapshot' => $this->client->email,
            'sms_consent_given' => true,
        ]);

        Payment::query()->create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => 'pi_test_'.$booking->id,
            'stripe_charge_id' => 'ch_test_'.$booking->id,
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'status' => PaymentStatus::Succeeded,
            'idempotency_key' => 'pi-test-'.$booking->id,
            'paid_at' => now('UTC'),
        ]);

        return $booking;
    }

    private function bindFakeStripe(): object
    {
        $spy = new class implements StripeGatewayInterface
        {
            public int $transferCalls = 0;

            public function createPaymentIntent(array $params, string $idempotencyKey): array
            {
                return ['id' => 'pi_fake', 'client_secret' => 'sec_fake', 'status' => 'requires_payment_method'];
            }

            public function createRefund(array $params, string $idempotencyKey): array
            {
                return ['id' => 're_fake', 'status' => 'succeeded', 'failure_reason' => null];
            }

            public function createTransfer(array $params, string $idempotencyKey): array
            {
                $this->transferCalls++;

                return ['id' => 'tr_fake_'.$this->transferCalls];
            }

            public function createExpressAccount(array $params, string $idempotencyKey): array
            {
                return ['id' => 'acct_fake'];
            }

            public function createAccountLink(string $accountId, string $returnUrl, string $refreshUrl): array
            {
                return ['url' => 'https://stripe.test/onboard'];
            }

            public function constructWebhookEvent(string $payload, string $sigHeader, string $secret): array
            {
                return [];
            }
        };

        $this->app->instance(StripeGatewayInterface::class, $spy);

        return $spy;
    }
}
