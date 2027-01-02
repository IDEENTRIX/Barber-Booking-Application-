<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\Service;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        $start = now('UTC')->addDays(2)->setTime(14, 0);

        return [
            'booking_ref' => 'BK-'.strtoupper(Str::random(10)),
            'shop_id' => Shop::factory(),
            'chair_id' => fn (array $attrs) => Chair::factory()->create(['shop_id' => $attrs['shop_id']])->id,
            'client_user_id' => User::factory()->client(),
            'service_id' => fn (array $attrs) => Service::factory()->create(['shop_id' => $attrs['shop_id']])->id,
            'service_name_snapshot' => 'Skin Fade',
            'duration_minutes_snapshot' => 30,
            'price_minor_snapshot' => 4000,
            'deposit_minor_snapshot' => 1500,
            'currency_code' => 'USD',
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes(30),
            'buffer_minutes_snapshot' => 0,
            'source' => 'online',
            'sms_consent_given' => true,
            'shop_timezone_snapshot' => 'America/New_York',
            'status' => BookingStatus::Booked,
            'deposit_status' => DepositStatus::Paid,
            'hold_expires_at' => null,
            'client_name_snapshot' => fake()->name(),
            'client_email_snapshot' => fake()->safeEmail(),
            'client_phone_snapshot' => '+15551234567',
            'notes' => null,
        ];
    }

    public function pendingPayment(): static
    {
        return $this->state(fn (): array => [
            'status' => BookingStatus::PendingPayment,
            'deposit_status' => DepositStatus::Pending,
            'hold_expires_at' => now('UTC')->addMinutes(10),
        ]);
    }
}
