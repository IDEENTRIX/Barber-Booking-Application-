<?php

namespace Tests\Feature\Booking;

use App\Contracts\SmsSenderInterface;
use App\Contracts\StripeGatewayInterface;
use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\ExceptionType;
use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\PaymentStatus;
use App\Enums\StripeOnboardingStatus;
use App\Enums\TransferStatus;
use App\Jobs\IssueDepositRefundJob;
use App\Jobs\IssueDepositTransferJob;
use App\Jobs\SendBookingNotificationJob;
use App\Models\Booking;
use App\Models\BookingReschedule;
use App\Models\Chair;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\ScheduleException;
use App\Models\Service;
use App\Models\Shop;
use App\Models\ShopHour;
use App\Models\StripeTransfer;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingNotificationService;
use App\Services\BookingService;
use App\Services\DepositService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RescheduleTimeOffAndCutoffTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;

    private User $owner;

    private User $barberUser;

    private Chair $chair1;

    private Chair $chair2;

    private Service $service;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow('2027-01-10T10:00:00Z');
        Mail::fake();

        $this->app->instance(SmsSenderInterface::class, new class implements SmsSenderInterface
        {
            public function send(string $toE164, string $body): string
            {
                return 'SM_test';
            }
        });

        $this->owner = User::factory()->shopOwner()->create();
        $this->barberUser = User::factory()->barber()->create();
        $this->client = User::factory()->client()->create();

        $this->shop = Shop::factory()->for($this->owner, 'owner')->create([
            'timezone' => 'UTC',
            'currency_code' => 'USD',
            'is_published' => true,
            'free_cancellation_cutoff_minutes' => 1440, // 24 hours
            'stripe_account_id' => 'acct_test_shop1',
            'stripe_onboarding_status' => StripeOnboardingStatus::Complete,
            'charges_enabled' => true,
            'payouts_enabled' => true,
        ]);

        $this->chair1 = Chair::factory()->for($this->shop)->create([
            'barber_user_id' => $this->barberUser->id,
            'display_name' => 'Chair 1',
            'is_active' => true,
        ]);
        $this->chair2 = Chair::factory()->for($this->shop)->create([
            'display_name' => 'Chair 2',
            'is_active' => true,
        ]);
        $this->service = Service::factory()->for($this->shop)->create([
            'duration_minutes' => 30,
            'price_minor' => 5000,
            'deposit_minor' => 2000,
            'currency_code' => 'USD',
            'is_active' => true,
        ]);

        // Open Mon-Sun 09:00-18:00 UTC for predictable test dates
        for ($d = 0; $d <= 6; $d++) {
            ShopHour::factory()->for($this->shop)->create([
                'day_of_week' => $d,
                'open_time' => '09:00',
                'close_time' => '18:00',
                'is_closed' => false,
            ]);
        }
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_client_reschedules_in_one_transaction_carries_deposit_and_recalculates_reminders(): void
    {
        Queue::fake();

        $booking = $this->createPaidBookedAppointment('2027-01-13T12:00:00Z', $this->chair1);
        app(BookingNotificationService::class)->scheduleBookingConfirmed($booking);

        $oldReminder = NotificationLog::query()
            ->where('booking_id', $booking->id)
            ->where('notification_type', NotificationType::Reminder24hClient->value)
            ->where('channel', NotificationChannel::Email->value)
            ->where('schedule_version', 0)
            ->firstOrFail();

        $initialPaymentCount = Payment::query()->where('booking_id', $booking->id)->count();

        // Reschedule slightly overlapping previous slot AND test chair move works cleanly
        Sanctum::actingAs($this->client);
        $res = $this->postJson("/api/v1/bookings/{$booking->booking_ref}/reschedule", [
            'chair_id' => $this->chair2->id,
            'starts_at' => '2027-01-13T12:15:00Z',
            'reason' => 'Prefer Chair 2',
        ]);

        $res->assertOk()
            ->assertJsonPath('data.chair_id', $this->chair2->id)
            ->assertJsonPath('data.starts_at', '2027-01-13T12:15:00Z')
            ->assertJsonPath('data.ends_at', '2027-01-13T12:45:00Z')
            ->assertJsonPath('data.deposit_status', DepositStatus::Paid->value)
            ->assertJsonPath('data.reschedule_count', 1)
            ->assertJsonPath('data.last_rescheduled_by_role', 'client')
            ->assertJsonPath('data.cancellation_cutoff_minutes_snapshot', 1440);

        // No second payment charged
        $this->assertSame($initialPaymentCount, Payment::query()->where('booking_id', $booking->id)->count());

        // Audit record written
        $audit = BookingReschedule::query()->where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame($this->chair1->id, $audit->from_chair_id);
        $this->assertSame($this->chair2->id, $audit->to_chair_id);
        $this->assertSame(1, $audit->schedule_version);

        // Old reminder marked stale and new reminders/notifications created at schedule_version=1
        $this->assertSame(NotificationStatus::SkippedStaleSchedule, $oldReminder->fresh()->status);

        $this->assertDatabaseHas('notification_logs', [
            'booking_id' => $booking->id,
            'notification_type' => NotificationType::BookingRescheduledClient->value,
            'channel' => NotificationChannel::Email->value,
            'schedule_version' => 1,
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'booking_id' => $booking->id,
            'notification_type' => NotificationType::RescheduledBookingBarber->value,
            'channel' => NotificationChannel::Sms->value,
            'schedule_version' => 1,
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'booking_id' => $booking->id,
            'notification_type' => NotificationType::Reminder24hClient->value,
            'channel' => NotificationChannel::Email->value,
            'schedule_version' => 1,
            'scheduled_for' => CarbonImmutable::parse('2027-01-12T12:15:00Z')->toDateTimeString(),
        ]);

        // Even if a stale queued job executes after the reschedule, it skips safely without sending
        $staleLog = NotificationLog::query()
            ->where('booking_id', $booking->id)
            ->where('notification_type', NotificationType::Reminder2hClient->value)
            ->where('channel', NotificationChannel::Email->value)
            ->where('schedule_version', 0)
            ->firstOrFail();
        $staleLog->status = NotificationStatus::Queued;
        $staleLog->save();
        (new SendBookingNotificationJob($staleLog->id))->handle(app(SmsSenderInterface::class));
        $this->assertSame(NotificationStatus::SkippedStaleSchedule, $staleLog->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_cutoff_blocks_late_client_reschedule_and_barber_can_still_reschedule(): void
    {
        Queue::fake();
        $booking = $this->createPaidBookedAppointment('2027-01-11T09:00:00Z', $this->chair1); // 23h away (< 24h cut-off)

        // Client cannot reschedule past cut-off (anti-avoidance rule)
        Sanctum::actingAs($this->client);
        $this->postJson("/api/v1/bookings/{$booking->booking_ref}/reschedule", [
            'chair_id' => $this->chair1->id,
            'starts_at' => '2027-01-15T12:00:00Z',
        ])->assertStatus(422);

        $this->assertSame('2027-01-11T09:00:00Z', $booking->fresh()->starts_at->utc()->toIso8601ZuluString());

        // Barber CAN reschedule past client cut-off
        Sanctum::actingAs($this->owner);
        $this->postJson("/api/v1/barber/bookings/{$booking->booking_ref}/reschedule", [
            'chair_id' => $this->chair2->id,
            'starts_at' => '2027-01-15T12:00:00Z',
            'reason' => 'Barber moved slot',
        ])->assertOk()
            ->assertJsonPath('data.chair_id', $this->chair2->id)
            ->assertJsonPath('data.last_rescheduled_by_role', 'shop_owner');
    }

    public function test_client_reschedule_cannot_take_occupied_slot_or_other_users_booking(): void
    {
        Queue::fake();
        $otherClient = User::factory()->client()->create();
        $otherOwner = User::factory()->shopOwner()->create();
        Shop::factory()->for($otherOwner, 'owner')->create();

        $bookingA = $this->createPaidBookedAppointment('2027-01-13T10:00:00Z', $this->chair1);
        $this->createPaidBookedAppointment('2027-01-13T14:00:00Z', $this->chair1, $otherClient);

        Sanctum::actingAs($this->client);
        $this->postJson("/api/v1/bookings/{$bookingA->booking_ref}/reschedule", [
            'chair_id' => $this->chair1->id,
            'starts_at' => '2027-01-13T14:00:00Z',
        ])->assertConflict();

        // Original slot unchanged
        $this->assertSame('2027-01-13T10:00:00Z', $bookingA->fresh()->starts_at->utc()->toIso8601ZuluString());

        // Other client & other shop blocked
        Sanctum::actingAs($otherClient);
        $this->postJson("/api/v1/bookings/{$bookingA->booking_ref}/reschedule", [
            'chair_id' => $this->chair2->id,
            'starts_at' => '2027-01-13T16:00:00Z',
        ])->assertForbidden();

        Sanctum::actingAs($otherOwner);
        $this->postJson("/api/v1/barber/bookings/{$bookingA->booking_ref}/reschedule", [
            'chair_id' => $this->chair2->id,
            'starts_at' => '2027-01-13T16:00:00Z',
        ])->assertForbidden();
    }

    public function test_time_off_removes_open_slots_warns_on_conflicts_and_never_auto_cancels(): void
    {
        Queue::fake();
        $existingBooking = $this->createPaidBookedAppointment('2027-01-13T11:00:00Z', $this->chair1);

        // Assigned barber can block break on own chair and receives conflict warning without cancellation
        Sanctum::actingAs($this->barberUser);
        $res = $this->postJson('/api/v1/barber/exceptions', [
            'chair_id' => $this->chair1->id,
            'exception_type' => ExceptionType::Break->value,
            'starts_at' => '2027-01-13T10:30:00Z',
            'ends_at' => '2027-01-13T12:00:00Z',
            'reason' => 'Doctor visit',
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.exception_type', 'break')
            ->assertJsonPath('warnings.conflicting_bookings_count', 1)
            ->assertJsonPath('warnings.conflicting_bookings.0.booking_ref', $existingBooking->booking_ref);

        // Existing booking MUST NOT be auto-cancelled
        $this->assertSame(BookingStatus::Booked, $existingBooking->fresh()->status);

        // Barber cannot block another chair in the shop
        $this->postJson('/api/v1/barber/exceptions', [
            'chair_id' => $this->chair2->id,
            'exception_type' => ExceptionType::Blocked->value,
            'starts_at' => '2027-01-13T13:00:00Z',
            'ends_at' => '2027-01-13T14:00:00Z',
        ])->assertUnprocessable();

        // Availability removes blocked slots on chair1, leaves chair2 open
        $availability = app(AvailabilityService::class)->getSlots($this->shop, $this->service, '2027-01-13');
        $chair1Blocked = collect($availability)->where('chair_id', $this->chair1->id)->where('starts_at', '2027-01-13T11:00:00Z');
        $chair2Open = collect($availability)->where('chair_id', $this->chair2->id)->where('starts_at', '2027-01-13T11:00:00Z');
        $this->assertCount(0, $chair1Blocked);
        $this->assertCount(1, $chair2Open);

        // Rescheduling into blocked time off is rejected
        $otherBooking = $this->createPaidBookedAppointment('2027-01-14T15:00:00Z', $this->chair1);
        Sanctum::actingAs($this->client);
        $this->postJson("/api/v1/bookings/{$otherBooking->booking_ref}/reschedule", [
            'chair_id' => $this->chair1->id,
            'starts_at' => '2027-01-13T11:30:00Z',
        ])->assertConflict();

        // Deleting time off restores open slots (11:30Z is now free; 11:00Z stays occupied by the uncancelled booking)
        $exceptionId = (int) $res->json('data.id');
        Sanctum::actingAs($this->barberUser);
        $this->deleteJson("/api/v1/barber/exceptions/{$exceptionId}")->assertNoContent();
        $this->assertFalse(ScheduleException::query()->whereKey($exceptionId)->exists());

        $restored = app(AvailabilityService::class)->getSlots($this->shop, $this->service, '2027-01-13', $this->chair1);
        $this->assertCount(0, collect($restored)->where('starts_at', '2027-01-13T11:00:00Z'));
        $this->assertCount(1, collect($restored)->where('starts_at', '2027-01-13T11:30:00Z'));
    }

    public function test_cancellation_cutoff_refunds_before_keeps_after_and_uses_booking_snapshot(): void
    {
        Queue::fake();

        // 1. Booking 48h out under 24h cut-off -> free refund
        $earlyBooking = $this->createPaidBookedAppointment('2027-01-12T12:00:00Z', $this->chair1);

        // Shop later tightens cut-off to 72 hours (4320 min) — must NOT affect $earlyBooking!
        $this->shop->free_cancellation_cutoff_minutes = 4320;
        $this->shop->save();
        $this->assertSame(1440, $earlyBooking->fresh()->cancellation_cutoff_minutes_snapshot);

        Sanctum::actingAs($this->client);
        $this->postJson("/api/v1/bookings/{$earlyBooking->booking_ref}/cancel")
            ->assertOk()
            ->assertJsonPath('meta.deposit_outcome', 'refund_pending')
            ->assertJsonPath('data.deposit_status', DepositStatus::RefundPending->value);

        Queue::assertPushed(IssueDepositRefundJob::class, fn (IssueDepositRefundJob $j): bool => $j->bookingId === $earlyBooking->id && $j->reason === 'client_cancel');

        // 2. New booking under 72h cut-off cancelled 48h out -> deposit KEPT + late_cancel transfer queued
        $lateBooking = $this->createPaidBookedAppointment('2027-01-12T14:00:00Z', $this->chair2);
        $this->assertSame(4320, $lateBooking->cancellation_cutoff_minutes_snapshot);

        $this->postJson("/api/v1/bookings/{$lateBooking->booking_ref}/cancel")
            ->assertOk()
            ->assertJsonPath('meta.deposit_outcome', 'kept')
            ->assertJsonPath('data.deposit_status', DepositStatus::Kept->value);

        Queue::assertPushed(IssueDepositTransferJob::class, fn (IssueDepositTransferJob $j): bool => $j->bookingId === $lateBooking->id && $j->outcome === 'late_cancel');

        // 3. Barber cancel past cut-off ALWAYS refunds
        $barberCancelBooking = $this->createPaidBookedAppointment('2027-01-11T10:00:00Z', $this->chair1);
        Sanctum::actingAs($this->owner);
        $this->postJson("/api/v1/barber/bookings/{$barberCancelBooking->booking_ref}/cancel")
            ->assertOk();

        Queue::assertPushed(IssueDepositRefundJob::class, fn (IssueDepositRefundJob $j): bool => $j->bookingId === $barberCancelBooking->id && $j->reason === 'barber_cancel');
    }

    public function test_late_cancel_transfer_runs_idempotently_via_deposit_service(): void
    {
        $booking = $this->createPaidBookedAppointment('2027-01-11T10:00:00Z', $this->chair1);
        $booking->status = BookingStatus::Cancelled;
        $booking->deposit_status = DepositStatus::Kept;
        $booking->save();

        $fakeStripe = new class implements StripeGatewayInterface
        {
            public int $transferCalls = 0;

            public function createPaymentIntent(array $params, string $idempotencyKey): array
            {
                return ['id' => 'pi_test', 'client_secret' => 'sec_test', 'status' => 'requires_payment_method'];
            }

            public function createRefund(array $params, string $idempotencyKey): array
            {
                return ['id' => 're_test', 'status' => 'succeeded', 'failure_reason' => null];
            }

            public function createTransfer(array $params, string $idempotencyKey): array
            {
                $this->transferCalls++;

                return ['id' => 'tr_late_cancel_1'];
            }

            public function createExpressAccount(array $params, string $idempotencyKey): array
            {
                return ['id' => 'acct_test'];
            }

            public function createAccountLink(string $accountId, string $returnUrl, string $refreshUrl): array
            {
                return ['url' => 'https://example.test'];
            }

            public function constructWebhookEvent(string $rawPayload, string $signatureHeader, string $secret): array
            {
                return [];
            }
        };

        $this->app->instance(StripeGatewayInterface::class, $fakeStripe);
        $depositService = app(DepositService::class);

        $first = $depositService->initiateTransfer($booking, 'late_cancel');
        $second = $depositService->initiateTransfer($booking, 'late_cancel');

        $this->assertNotNull($first);
        $this->assertSame($first->id, $second?->id);
        $this->assertSame(TransferStatus::Succeeded, $first->status);
        $this->assertSame('late_cancel', $first->reason);
        $this->assertSame(1, $fakeStripe->transferCalls);
        $this->assertSame(1, StripeTransfer::query()->where('booking_id', $booking->id)->count());
    }

    public function test_dst_spring_forward_evaluates_cutoff_in_exact_utc_minutes(): void
    {
        // US spring-forward in America/New_York occurs on 2027-03-14 at 02:00 EST -> 03:00 EDT
        $nyShop = Shop::factory()->create([
            'timezone' => 'America/New_York',
            'currency_code' => 'USD',
            'is_published' => true,
            'free_cancellation_cutoff_minutes' => 1440, // exact 24 real hours
        ]);
        $chair = Chair::factory()->for($nyShop)->create();
        $service = Service::factory()->for($nyShop)->create([
            'duration_minutes' => 30,
            'price_minor' => 4500,
            'deposit_minor' => 1500,
            'currency_code' => 'USD',
        ]);
        ShopHour::factory()->for($nyShop)->create([
            'day_of_week' => 0, // Sunday 2027-03-14
            'open_time' => '09:00',
            'close_time' => '17:00',
            'is_closed' => false,
        ]);

        // 2027-03-14 10:00 EDT = 2027-03-14T14:00:00Z
        // Exact 24h earlier in UTC = 2027-03-13T14:00:00Z (which is 09:00 EST, NOT 10:00 EST!)
        CarbonImmutable::setTestNow('2027-03-12T12:00:00Z');
        $booking = app(BookingService::class)->createHold(
            $this->client,
            $nyShop,
            $chair,
            $service,
            CarbonImmutable::parse('2027-03-14T14:00:00Z'),
        );
        $booking->status = BookingStatus::Booked;
        $booking->deposit_status = DepositStatus::Paid;
        $booking->save();

        $this->assertSame('2027-03-13T14:00:00Z', $booking->cancellationCutoffAtUtc()?->toIso8601ZuluString());
        $this->assertTrue($booking->isWithinFreeCancellationWindow(CarbonImmutable::parse('2027-03-13T13:59:59Z')));
        $this->assertFalse($booking->isWithinFreeCancellationWindow(CarbonImmutable::parse('2027-03-13T14:00:00Z')));
    }

    public function test_zero_cutoff_always_keeps_deposit_and_blocks_client_reschedule(): void
    {
        Queue::fake();
        $this->shop->free_cancellation_cutoff_minutes = 0;
        $this->shop->save();

        $booking = $this->createPaidBookedAppointment('2027-01-20T12:00:00Z', $this->chair1);
        $this->assertSame(0, $booking->cancellation_cutoff_minutes_snapshot);

        Sanctum::actingAs($this->client);
        // Client cannot reschedule even 10 days out when cut-off is 0
        $this->postJson("/api/v1/bookings/{$booking->booking_ref}/reschedule", [
            'chair_id' => $this->chair2->id,
            'starts_at' => '2027-01-21T12:00:00Z',
        ])->assertStatus(422);

        // Client cancellation keeps deposit and triggers late_cancel transfer
        $this->postJson("/api/v1/bookings/{$booking->booking_ref}/cancel")
            ->assertOk()
            ->assertJsonPath('meta.deposit_outcome', 'kept')
            ->assertJsonPath('data.deposit_status', DepositStatus::Kept->value);

        Queue::assertPushed(IssueDepositTransferJob::class, fn (IssueDepositTransferJob $j): bool => $j->bookingId === $booking->id && $j->outcome === 'late_cancel');
    }

    public function test_dst_spring_forward_reschedule_recalculates_reminders_in_exact_utc(): void
    {
        Queue::fake();
        $nyShop = Shop::factory()->create([
            'timezone' => 'America/New_York',
            'currency_code' => 'USD',
            'is_published' => true,
            'free_cancellation_cutoff_minutes' => 1440,
        ]);
        $chair = Chair::factory()->for($nyShop)->create();
        $service = Service::factory()->for($nyShop)->create([
            'duration_minutes' => 30,
            'price_minor' => 4500,
            'deposit_minor' => 1500,
            'currency_code' => 'USD',
        ]);
        ShopHour::factory()->for($nyShop)->create([
            'day_of_week' => 0, // Sunday 2027-03-14 (US spring-forward day)
            'open_time' => '09:00',
            'close_time' => '17:00',
            'is_closed' => false,
        ]);

        // Book 2027-03-14 10:00 EDT (14:00Z) on 2027-03-12 12:00Z
        CarbonImmutable::setTestNow('2027-03-12T12:00:00Z');
        $booking = app(BookingService::class)->createHold(
            $this->client,
            $nyShop,
            $chair,
            $service,
            CarbonImmutable::parse('2027-03-14T14:00:00Z'),
        );
        $booking->status = BookingStatus::Booked;
        $booking->deposit_status = DepositStatus::Paid;
        $booking->save();
        app(BookingNotificationService::class)->scheduleBookingConfirmed($booking);

        // Reschedule to 2027-03-14 12:00 EDT (16:00Z)
        // Exact 24h reminder in UTC must be 2027-03-13T16:00:00Z (11:00 EST)
        Sanctum::actingAs($this->client);
        $this->postJson("/api/v1/bookings/{$booking->booking_ref}/reschedule", [
            'chair_id' => $chair->id,
            'starts_at' => '2027-03-14T16:00:00Z',
        ])->assertOk();

        $this->assertDatabaseHas('notification_logs', [
            'booking_id' => $booking->id,
            'notification_type' => NotificationType::Reminder24hClient->value,
            'channel' => NotificationChannel::Email->value,
            'schedule_version' => 1,
            'scheduled_for' => '2027-03-13 16:00:00',
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'booking_id' => $booking->id,
            'notification_type' => NotificationType::Reminder2hClient->value,
            'channel' => NotificationChannel::Sms->value,
            'schedule_version' => 1,
            'scheduled_for' => '2027-03-14 14:00:00',
        ]);
    }

    public function test_client_web_reschedule_and_late_cancel_respect_cutoff(): void
    {
        Queue::fake();
        $booking = $this->createPaidBookedAppointment('2027-01-13T12:00:00Z', $this->chair1);

        $this->actingAs($this->client)
            ->post(route('web.bookings.reschedule', $booking), [
                'chair_id' => $this->chair2->id,
                'local_starts_at' => '2027-01-13T15:00',
            ])
            ->assertRedirect(route('web.bookings'));

        $this->assertSame($this->chair2->id, $booking->fresh()->chair_id);
        $this->assertSame(1, $booking->fresh()->reschedule_count);

        // Move close to appointment (inside 24h cut-off) -> late cancel keeps deposit
        $booking->starts_at = CarbonImmutable::parse('2027-01-10T20:00:00Z');
        $booking->ends_at = CarbonImmutable::parse('2027-01-10T20:30:00Z');
        $booking->save();

        $this->actingAs($this->client)
            ->post(route('web.bookings.cancel', $booking))
            ->assertRedirect(route('web.bookings'));

        $this->assertSame(DepositStatus::Kept, $booking->fresh()->deposit_status);
        Queue::assertPushed(IssueDepositTransferJob::class, fn (IssueDepositTransferJob $j): bool => $j->bookingId === $booking->id && $j->outcome === 'late_cancel');
    }

    private function createPaidBookedAppointment(string $startsAtUtc, Chair $chair, ?User $client = null): Booking
    {
        $bookingService = app(BookingService::class);
        $booking = $bookingService->createHold(
            $client ?? $this->client,
            $this->shop,
            $chair,
            $this->service,
            CarbonImmutable::parse($startsAtUtc),
        );

        Payment::query()->create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => 'pi_test_'.$booking->booking_ref,
            'stripe_charge_id' => 'ch_test_'.$booking->booking_ref,
            'amount_minor' => $booking->deposit_minor_snapshot,
            'currency_code' => $booking->currency_code,
            'status' => PaymentStatus::Succeeded,
            'idempotency_key' => 'pi-key-'.$booking->booking_ref,
        ]);

        $booking->status = BookingStatus::Booked;
        $booking->deposit_status = DepositStatus::Paid;
        $booking->save();

        return $booking;
    }
}
