<?php

namespace Tests\Feature\Api\V1;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClientPaymentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_payments_endpoint_returns_only_own_payments_and_accurate_totals(): void
    {
        $client = User::factory()->client()->create();
        $otherClient = User::factory()->client()->create();

        // 1. Paid & held deposit ($15.00)
        $b1 = Booking::factory()->create([
            'client_user_id' => $client->id,
            'status' => BookingStatus::Booked,
            'deposit_status' => DepositStatus::Paid,
            'deposit_minor_snapshot' => 1500,
            'currency_code' => 'USD',
        ]);
        Payment::query()->create([
            'booking_id' => $b1->id,
            'stripe_payment_intent_id' => 'pi_own_1',
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'status' => PaymentStatus::Succeeded,
            'idempotency_key' => 'key-own-1',
            'paid_at' => now('UTC'),
        ]);

        // 2. Refunded deposit ($20.00)
        $b2 = Booking::factory()->create([
            'client_user_id' => $client->id,
            'status' => BookingStatus::Cancelled,
            'deposit_status' => DepositStatus::Refunded,
            'deposit_minor_snapshot' => 2000,
            'currency_code' => 'USD',
        ]);
        Payment::query()->create([
            'booking_id' => $b2->id,
            'stripe_payment_intent_id' => 'pi_own_2',
            'amount_minor' => 2000,
            'currency_code' => 'USD',
            'status' => PaymentStatus::Refunded,
            'idempotency_key' => 'key-own-2',
            'paid_at' => now('UTC'),
        ]);

        // 3. Kept deposit ($10.00)
        $b3 = Booking::factory()->create([
            'client_user_id' => $client->id,
            'status' => BookingStatus::NoShow,
            'deposit_status' => DepositStatus::Kept,
            'deposit_minor_snapshot' => 1000,
            'currency_code' => 'USD',
        ]);
        Payment::query()->create([
            'booking_id' => $b3->id,
            'stripe_payment_intent_id' => 'pi_own_3',
            'amount_minor' => 1000,
            'currency_code' => 'USD',
            'status' => PaymentStatus::Succeeded,
            'idempotency_key' => 'key-own-3',
            'paid_at' => now('UTC'),
        ]);

        // Other client's payment MUST NOT appear
        $otherBooking = Booking::factory()->create([
            'client_user_id' => $otherClient->id,
            'deposit_minor_snapshot' => 9900,
        ]);
        Payment::query()->create([
            'booking_id' => $otherBooking->id,
            'stripe_payment_intent_id' => 'pi_other_1',
            'amount_minor' => 9900,
            'currency_code' => 'USD',
            'status' => PaymentStatus::Succeeded,
            'idempotency_key' => 'key-other-1',
        ]);

        Sanctum::actingAs($client);
        $this->getJson('/api/v1/payments')
            ->assertOk()
            ->assertJsonPath('summary.count', 3)
            ->assertJsonPath('summary.total_paid_minor', 4500)
            ->assertJsonPath('summary.total_refunded_minor', 2000)
            ->assertJsonPath('summary.held_minor', 1500)
            ->assertJsonPath('summary.kept_minor', 1000)
            ->assertJsonMissing(['booking_ref' => $otherBooking->booking_ref]);
    }

    public function test_client_web_payments_page_requires_auth_and_renders_totals(): void
    {
        $this->get('/payments')->assertRedirect('/login');

        $client = User::factory()->client()->create();
        $booking = Booking::factory()->create([
            'client_user_id' => $client->id,
            'status' => BookingStatus::Booked,
            'deposit_status' => DepositStatus::Paid,
            'deposit_minor_snapshot' => 1500,
            'currency_code' => 'USD',
        ]);
        Payment::query()->create([
            'booking_id' => $booking->id,
            'stripe_payment_intent_id' => 'pi_web_1',
            'amount_minor' => 1500,
            'currency_code' => 'USD',
            'status' => PaymentStatus::Succeeded,
            'idempotency_key' => 'key-web-1',
            'paid_at' => now('UTC'),
        ]);

        $this->actingAs($client, 'web')
            ->get('/payments')
            ->assertOk()
            ->assertSee('PAYMENTS &amp; DEPOSITS', false)
            ->assertSee('$15.00')
            ->assertSee($booking->booking_ref);
    }
}
