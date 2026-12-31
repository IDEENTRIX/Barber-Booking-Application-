<?php

namespace Tests\Feature\Api\V1;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Exceptions\InvalidBookingTransitionException;
use App\Jobs\ExpireBookingHoldsJob;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\Service;
use App\Models\Shop;
use App\Models\ShopHour;
use App\Models\User;
use App\Services\BookingService;
use App\Services\BookingStateMachine;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingEngineTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;

    private Chair $chair1;

    private Chair $chair2;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow('2027-01-10T12:00:00Z');

        $this->shop = Shop::factory()->create([
            'timezone' => 'UTC',
            'currency_code' => 'USD',
            'is_published' => true,
        ]);
        $this->chair1 = Chair::factory()->for($this->shop)->create();
        $this->chair2 = Chair::factory()->for($this->shop)->create();
        $this->service = Service::factory()->for($this->shop)->create([
            'duration_minutes' => 30,
            'price_minor' => 4000,
            'deposit_minor' => 1500,
            'currency_code' => 'USD',
        ]);

        // Monday 2027-01-11
        ShopHour::factory()->for($this->shop)->create([
            'day_of_week' => 1,
            'open_time' => '09:00',
            'close_time' => '17:00',
            'is_closed' => false,
        ]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_client_creates_hold_and_overlapping_booking_on_same_chair_is_rejected(): void
    {
        $client1 = User::factory()->client()->create();
        $client2 = User::factory()->client()->create();

        Sanctum::actingAs($client1);
        $first = $this->postJson('/api/v1/bookings', [
            'shop_id' => $this->shop->id,
            'chair_id' => $this->chair1->id,
            'service_id' => $this->service->id,
            'starts_at' => '2027-01-11T10:00:00Z',
        ]);

        $first->assertCreated()
            ->assertJsonPath('data.status', BookingStatus::PendingPayment->value)
            ->assertJsonPath('data.deposit_status', DepositStatus::Pending->value)
            ->assertJsonPath('data.hold_expires_at', '2027-01-10T12:10:00Z');

        Sanctum::actingAs($client2);

        // Exact overlap must fail with 409
        $this->postJson('/api/v1/bookings', [
            'shop_id' => $this->shop->id,
            'chair_id' => $this->chair1->id,
            'service_id' => $this->service->id,
            'starts_at' => '2027-01-11T10:00:00Z',
        ])->assertConflict();

        // Partial overlap must fail with 409
        $this->postJson('/api/v1/bookings', [
            'shop_id' => $this->shop->id,
            'chair_id' => $this->chair1->id,
            'service_id' => $this->service->id,
            'starts_at' => '2027-01-11T10:15:00Z',
        ])->assertConflict();

        // Back-to-back slot [10:30, 11:00) succeeds
        $this->postJson('/api/v1/bookings', [
            'shop_id' => $this->shop->id,
            'chair_id' => $this->chair1->id,
            'service_id' => $this->service->id,
            'starts_at' => '2027-01-11T10:30:00Z',
        ])->assertCreated();

        // Same time on a different chair succeeds
        $this->postJson('/api/v1/bookings', [
            'shop_id' => $this->shop->id,
            'chair_id' => $this->chair2->id,
            'service_id' => $this->service->id,
            'starts_at' => '2027-01-11T10:00:00Z',
        ])->assertCreated();
    }

    public function test_expired_hold_releases_slot_and_late_payment_rebooks_if_free(): void
    {
        $client = User::factory()->client()->create();
        $bookingService = app(BookingService::class);

        $booking = $bookingService->createHold(
            $client,
            $this->shop,
            $this->chair1,
            $this->service,
            CarbonImmutable::parse('2027-01-11T11:00:00Z'),
        );

        // Advance past 10-minute hold
        CarbonImmutable::setTestNow('2027-01-10T12:11:00Z');
        (new ExpireBookingHoldsJob)->handle($bookingService);

        $booking->refresh();
        $this->assertSame(BookingStatus::Expired, $booking->status);
        $this->assertNotNull($booking->expired_at);

        // Late payment arrives while slot is still free -> rebooked!
        $result = $bookingService->confirmFromPayment($booking);
        $this->assertSame('rebooked', $result['outcome']);
        $this->assertSame(BookingStatus::Booked, $result['booking']->status);
        $this->assertSame(DepositStatus::Paid, $result['booking']->deposit_status);
    }

    public function test_late_payment_after_slot_taken_stays_expired_and_flags_refund(): void
    {
        $client1 = User::factory()->client()->create();
        $client2 = User::factory()->client()->create();
        $bookingService = app(BookingService::class);

        $expiredHold = $bookingService->createHold(
            $client1,
            $this->shop,
            $this->chair1,
            $this->service,
            CarbonImmutable::parse('2027-01-11T11:00:00Z'),
        );

        CarbonImmutable::setTestNow('2027-01-10T12:11:00Z');
        $bookingService->expireStaleHolds();
        $expiredHold->refresh();

        // Client 2 books the freed slot
        $bookingService->createHold(
            $client2,
            $this->shop,
            $this->chair1,
            $this->service,
            CarbonImmutable::parse('2027-01-11T11:00:00Z'),
        );

        // Late payment for Client 1 arrives -> conflict, stays expired, deposit flagged refund_pending
        $result = $bookingService->confirmFromPayment($expiredHold);
        $this->assertSame('conflict_refund_required', $result['outcome']);
        $this->assertSame(BookingStatus::Expired, $result['booking']->status);
        $this->assertSame(DepositStatus::RefundPending, $result['booking']->deposit_status);
    }

    public function test_state_machine_enforces_allowed_transitions_and_logs_history(): void
    {
        $owner = $this->shop->owner;
        $machine = app(BookingStateMachine::class);
        $booking = Booking::factory()->create([
            'shop_id' => $this->shop->id,
            'chair_id' => $this->chair1->id,
            'service_id' => $this->service->id,
            'status' => BookingStatus::Booked,
        ]);

        $machine->transition($booking, BookingStatus::Confirmed, 'shop_owner', $owner);
        $machine->transition($booking, BookingStatus::Completed, 'shop_owner', $owner);

        $this->assertSame(BookingStatus::Completed, $booking->status);
        $this->assertSame(2, $booking->statusHistory()->count());

        $this->expectException(InvalidBookingTransitionException::class);
        $machine->transition($booking, BookingStatus::Cancelled, 'client');
    }

    public function test_booking_authorization_isolates_clients_and_shops(): void
    {
        $clientA = User::factory()->client()->create();
        $clientB = User::factory()->client()->create();
        $otherOwner = User::factory()->shopOwner()->create();
        Shop::factory()->for($otherOwner, 'owner')->create();

        $booking = Booking::factory()->create([
            'shop_id' => $this->shop->id,
            'chair_id' => $this->chair1->id,
            'service_id' => $this->service->id,
            'client_user_id' => $clientA->id,
            'status' => BookingStatus::Booked,
        ]);

        // Client B cannot view or cancel Client A's booking
        Sanctum::actingAs($clientB);
        $this->getJson("/api/v1/bookings/{$booking->booking_ref}")->assertForbidden();
        $this->postJson("/api/v1/bookings/{$booking->booking_ref}/cancel")->assertForbidden();

        // Other shop owner cannot view or manage Shop A's booking
        Sanctum::actingAs($otherOwner);
        $this->getJson("/api/v1/barber/bookings/{$booking->booking_ref}")->assertForbidden();
        $this->postJson("/api/v1/barber/bookings/{$booking->booking_ref}/confirm")->assertForbidden();
        $this->postJson("/api/v1/barber/bookings/{$booking->booking_ref}/complete")->assertForbidden();
        $this->postJson("/api/v1/barber/bookings/{$booking->booking_ref}/no-show")->assertForbidden();
        $this->postJson("/api/v1/barber/bookings/{$booking->booking_ref}/cancel")->assertForbidden();

        // Shop A's owner CAN confirm and complete
        Sanctum::actingAs($this->shop->owner);
        $this->postJson("/api/v1/barber/bookings/{$booking->booking_ref}/confirm")
            ->assertOk()
            ->assertJsonPath('data.status', BookingStatus::Confirmed->value);
        $this->postJson("/api/v1/barber/bookings/{$booking->booking_ref}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', BookingStatus::Completed->value);
    }
}
