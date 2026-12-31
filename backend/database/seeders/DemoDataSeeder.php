<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\PaymentStatus;
use App\Enums\StripeOnboardingStatus;
use App\Enums\SubscriptionPlanType;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\DepositLedgerEntry;
use App\Models\Payment;
use App\Models\PlatformAuditLog;
use App\Models\Service;
use App\Models\Shop;
use App\Models\ShopHour;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('DemoDataSeeder may only run in local or testing environments.');
        }

        $this->call(SpecialtySeeder::class);

        $demoPassword = (string) env('DEMO_SEED_PASSWORD', 'DemoPass123!');

        $admin = $this->upsertUser('admin@barberbook.local', 'Platform Admin', '+15550000001', UserRole::Admin, 'America/New_York', $demoPassword);
        $owner1 = $this->upsertUser('owner@barberbook.local', 'Marcus Cole', '+15550000002', UserRole::ShopOwner, 'America/Chicago', $demoPassword);
        $owner2 = $this->upsertUser('dallas@barberbook.local', 'Dante Brooks', '+15550000004', UserRole::ShopOwner, 'America/Chicago', $demoPassword);
        $owner3 = $this->upsertUser('chicago@barberbook.local', 'Julian Hayes', '+15550000005', UserRole::ShopOwner, 'America/Chicago', $demoPassword);
        $client1 = $this->upsertUser('client@barberbook.local', 'Alex Rivera', '+15550000003', UserRole::Client, 'America/Chicago', $demoPassword);
        $client2 = $this->upsertUser('jordan@barberbook.local', 'Jordan Carter', '+15550000006', UserRole::Client, 'America/Chicago', $demoPassword);

        $shop1 = $this->upsertShop($owner1, [
            'slug' => 'crown-cuts-austin',
            'name' => 'Crown Cuts Studio',
            'description' => 'Precision fades, razor shaves, and beard sculpting in downtown Austin.',
            'address_line1' => '408 Congress Ave',
            'city' => 'Austin',
            'region' => 'TX',
            'postal_code' => '78701',
            'country_code' => 'US',
            'latitude' => 30.2666,
            'longitude' => -97.7431,
            'timezone' => 'America/Chicago',
            'currency_code' => 'USD',
            'is_published' => true,
        ], ['fade', 'beard', 'shave'], StripeOnboardingStatus::Complete, SubscriptionPlanType::WholeShop, 'acct_demo_austin');

        $shop2 = $this->upsertShop($owner2, [
            'slug' => 'velvet-blade-dallas',
            'name' => 'Velvet Blade Barbershop',
            'description' => 'Modern grooming lounge specializing in 360 waves, tapers, and hot towel shaves.',
            'address_line1' => '2110 Main St',
            'city' => 'Dallas',
            'region' => 'TX',
            'postal_code' => '75201',
            'country_code' => 'US',
            'latitude' => 32.7801,
            'longitude' => -96.7970,
            'timezone' => 'America/Chicago',
            'currency_code' => 'USD',
            'is_published' => true,
        ], ['waves', 'fade'], StripeOnboardingStatus::Complete, SubscriptionPlanType::PerChair, 'acct_demo_dallas');

        $shop3 = $this->upsertShop($owner3, [
            'slug' => 'foundry-grooming-chicago',
            'name' => 'Foundry Grooming Co.',
            'description' => 'Classic craftsmanship meets contemporary fades in the West Loop.',
            'address_line1' => '912 W Fulton Market',
            'city' => 'Chicago',
            'region' => 'IL',
            'postal_code' => '60607',
            'country_code' => 'US',
            'latitude' => 41.8868,
            'longitude' => -87.6501,
            'timezone' => 'America/Chicago',
            'currency_code' => 'USD',
            'is_published' => true,
        ], ['fade', 'beard'], StripeOnboardingStatus::Pending, SubscriptionPlanType::PerChair, 'acct_demo_chicago');

        $chair1a = $this->upsertChair($shop1, 'Chair 1 — Marcus', $owner1->id, 1);
        $chair1b = $this->upsertChair($shop1, 'Chair 2 — Devon', null, 2);
        $chair2a = $this->upsertChair($shop2, 'Chair 1 — Dante', $owner2->id, 1);
        $chair3a = $this->upsertChair($shop3, 'Chair 1 — Julian', $owner3->id, 1);

        $svc1a = $this->upsertService($shop1, 'Skin Fade', 'Clipper and foil fade with hot towel finish.', 30, 4500, 1500, 1);
        $svc1b = $this->upsertService($shop1, 'Fade + Beard Trim', 'Full skin fade paired with razor-lined beard sculpt.', 45, 6500, 2000, 2);
        $svc2a = $this->upsertService($shop2, '360 Wave Cut & Lineup', 'Crisp wave maintenance with straight-razor finish.', 40, 5000, 1500, 1);
        $svc3a = $this->upsertService($shop3, 'Executive Cut & Shave', 'Tailored scissor cut and classic lather shave.', 60, 8000, 2500, 1);

        foreach ([$shop1, $shop2, $shop3] as $shop) {
            for ($day = 0; $day <= 6; $day++) {
                ShopHour::query()->updateOrCreate(
                    ['shop_id' => $shop->id, 'day_of_week' => $day],
                    [
                        'is_closed' => $day === 0,
                        'open_time' => $day === 0 ? null : '09:00',
                        'close_time' => $day === 0 ? null : '18:00',
                    ],
                );
            }
        }

        // Rich bookings + payments + append-only deposit ledger rows
        $samples = [
            ['BK-DEMO000001', $shop1, $chair1a, $client1, $svc1a, BookingStatus::Booked, DepositStatus::Paid, 1, 16],
            ['BK-DEMO000002', $shop1, $chair1b, $client2, $svc1b, BookingStatus::Confirmed, DepositStatus::Paid, 0, 19],
            ['BK-DEMO000003', $shop1, $chair1a, $client1, $svc1b, BookingStatus::Completed, DepositStatus::Applied, -1, 15],
            ['BK-DEMO000004', $shop1, $chair1b, $client2, $svc1a, BookingStatus::Completed, DepositStatus::Applied, -3, 14],
            ['BK-DEMO000005', $shop1, $chair1a, $client2, $svc1a, BookingStatus::NoShow, DepositStatus::Kept, -4, 17],
            ['BK-DEMO000006', $shop2, $chair2a, $client1, $svc2a, BookingStatus::Completed, DepositStatus::Applied, -2, 16],
            ['BK-DEMO000007', $shop2, $chair2a, $client2, $svc2a, BookingStatus::Completed, DepositStatus::Applied, -5, 13],
            ['BK-DEMO000008', $shop2, $chair2a, $client1, $svc2a, BookingStatus::Cancelled, DepositStatus::Refunded, -2, 18],
            ['BK-DEMO000009', $shop3, $chair3a, $client2, $svc3a, BookingStatus::Completed, DepositStatus::Applied, -6, 15],
            ['BK-DEMO000010', $shop3, $chair3a, $client1, $svc3a, BookingStatus::Booked, DepositStatus::Paid, 2, 17],
            ['BK-DEMO000011', $shop2, $chair2a, $client2, $svc2a, BookingStatus::Confirmed, DepositStatus::Paid, 0, 21],
            ['BK-DEMO000012', $shop1, $chair1a, $client1, $svc1a, BookingStatus::Completed, DepositStatus::Applied, -8, 15],
        ];

        foreach ($samples as [$ref, $shop, $chair, $client, $service, $status, $depStatus, $dayOffset, $hour]) {
            $booking = Booking::query()->where('booking_ref', $ref)->first();
            if ($booking !== null) {
                continue;
            }

            $start = now('UTC')->addDays($dayOffset)->setTime($hour, 0);
            $booking = new Booking;
            $booking->booking_ref = $ref;
            $booking->shop_id = $shop->id;
            $booking->chair_id = $chair->id;
            $booking->client_user_id = $client->id;
            $booking->service_id = $service->id;
            $booking->service_name_snapshot = $service->name;
            $booking->duration_minutes_snapshot = $service->duration_minutes;
            $booking->price_minor_snapshot = $service->price_minor;
            $booking->deposit_minor_snapshot = $service->deposit_minor;
            $booking->currency_code = 'USD';
            $booking->starts_at = $start;
            $booking->ends_at = $start->copy()->addMinutes($service->duration_minutes);
            $booking->shop_timezone_snapshot = $shop->timezone;
            $booking->status = $status;
            $booking->deposit_status = $depStatus;
            $booking->client_name_snapshot = $client->name;
            $booking->client_email_snapshot = $client->email;
            $booking->client_phone_snapshot = $client->phone_e164;
            $booking->confirmed_at = in_array($status, [BookingStatus::Confirmed, BookingStatus::Completed, BookingStatus::NoShow], true) ? $start->copy()->subHours(4) : null;
            $booking->completed_at = $status === BookingStatus::Completed ? $start->copy()->addMinutes($service->duration_minutes) : null;
            $booking->no_show_at = $status === BookingStatus::NoShow ? $start->copy()->addMinutes(15) : null;
            $booking->cancelled_at = $status === BookingStatus::Cancelled ? $start->copy()->subHours(6) : null;
            $booking->save();

            $payment = Payment::query()->create([
                'booking_id' => $booking->id,
                'stripe_payment_intent_id' => 'pi_demo_'.strtolower($ref),
                'stripe_charge_id' => 'ch_demo_'.strtolower($ref),
                'amount_minor' => $service->deposit_minor,
                'currency_code' => 'USD',
                'status' => $depStatus === DepositStatus::Refunded ? PaymentStatus::Refunded : PaymentStatus::Succeeded,
                'idempotency_key' => 'idem-demo-'.strtolower($ref),
                'paid_at' => $start->copy()->subDay(),
            ]);

            DepositLedgerEntry::query()->create([
                'booking_id' => $booking->id,
                'shop_id' => $shop->id,
                'payment_id' => $payment->id,
                'entry_type' => LedgerEntryType::ChargeSucceeded,
                'direction' => LedgerDirection::Credit,
                'amount_minor' => $service->deposit_minor,
                'currency_code' => 'USD',
                'stripe_object_type' => 'payment_intent',
                'stripe_object_id' => $payment->stripe_payment_intent_id,
                'idempotency_key' => 'led-demo-charge-'.strtolower($ref),
                'actor_type' => 'stripe_webhook',
                'notes' => "Deposit captured for {$ref}",
                'created_at' => $start->copy()->subDay(),
            ]);

            if ($depStatus === DepositStatus::Applied) {
                DepositLedgerEntry::query()->create([
                    'booking_id' => $booking->id,
                    'shop_id' => $shop->id,
                    'payment_id' => $payment->id,
                    'entry_type' => LedgerEntryType::TransferSucceeded,
                    'direction' => LedgerDirection::Debit,
                    'amount_minor' => $service->deposit_minor,
                    'currency_code' => 'USD',
                    'stripe_object_type' => 'transfer',
                    'stripe_object_id' => 'tr_demo_'.strtolower($ref),
                    'idempotency_key' => 'led-demo-tr-'.strtolower($ref),
                    'actor_type' => 'system',
                    'notes' => 'Applied on completion & transferred to shop',
                    'created_at' => $start->copy()->addHour(),
                ]);
            } elseif ($depStatus === DepositStatus::Kept) {
                DepositLedgerEntry::query()->create([
                    'booking_id' => $booking->id,
                    'shop_id' => $shop->id,
                    'payment_id' => $payment->id,
                    'entry_type' => LedgerEntryType::DepositKept,
                    'direction' => LedgerDirection::Info,
                    'amount_minor' => $service->deposit_minor,
                    'currency_code' => 'USD',
                    'idempotency_key' => 'led-demo-kept-'.strtolower($ref),
                    'actor_type' => 'shop_owner',
                    'notes' => 'Marked no-show; deposit kept for barber',
                    'created_at' => $start->copy()->addMinutes(20),
                ]);
            } elseif ($depStatus === DepositStatus::Refunded) {
                DepositLedgerEntry::query()->create([
                    'booking_id' => $booking->id,
                    'shop_id' => $shop->id,
                    'payment_id' => $payment->id,
                    'entry_type' => LedgerEntryType::RefundSucceeded,
                    'direction' => LedgerDirection::Debit,
                    'amount_minor' => $service->deposit_minor,
                    'currency_code' => 'USD',
                    'stripe_object_type' => 'refund',
                    'stripe_object_id' => 're_demo_'.strtolower($ref),
                    'idempotency_key' => 'led-demo-re-'.strtolower($ref),
                    'actor_type' => 'stripe_webhook',
                    'notes' => 'Full refund issued on client cancellation',
                    'created_at' => $start->copy()->subHours(5),
                ]);
            }
        }

        if (! PlatformAuditLog::query()->where('action', 'shop_onboarding_reviewed')->exists()) {
            PlatformAuditLog::query()->create([
                'admin_user_id' => $admin->id,
                'action' => 'shop_onboarding_reviewed',
                'subject_type' => Shop::class,
                'subject_id' => $shop1->id,
                'metadata' => ['shop_name' => $shop1->name, 'note' => 'Verified Connect Express payouts enabled'],
                'created_at' => now('UTC')->subDays(2),
            ]);
        }
    }

    private function upsertUser(string $email, string $name, string $phone, UserRole $role, string $tz, string $password): User
    {
        $user = User::query()->where('email', $email)->first();
        if ($user === null) {
            $user = new User([
                'name' => $name,
                'email' => $email,
                'phone_e164' => $phone,
                'password' => $password,
                'preferred_timezone' => $tz,
                'email_verified_at' => now(),
            ]);
        }
        $user->role = $role;
        $user->save();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $specialtySlugs
     */
    private function upsertShop(
        User $owner,
        array $attributes,
        array $specialtySlugs,
        StripeOnboardingStatus $onboarding,
        SubscriptionPlanType $plan,
        string $stripeAcctId,
    ): Shop {
        $shop = Shop::query()->where('slug', $attributes['slug'])->first();
        if ($shop === null) {
            $shop = new Shop($attributes);
            $shop->owner_id = $owner->id;
        }
        $shop->stripe_account_id = $stripeAcctId;
        $shop->stripe_onboarding_status = $onboarding;
        $shop->charges_enabled = $onboarding === StripeOnboardingStatus::Complete;
        $shop->payouts_enabled = $onboarding === StripeOnboardingStatus::Complete;
        $shop->subscription_plan_type = $plan;
        $shop->save();

        $ids = Specialty::query()->whereIn('slug', $specialtySlugs)->pluck('id')->all();
        $shop->specialties()->sync($ids);

        return $shop;
    }

    private function upsertChair(Shop $shop, string $name, ?int $barberUserId, int $order): Chair
    {
        $chair = Chair::query()->where('shop_id', $shop->id)->where('display_name', $name)->first();
        if ($chair === null) {
            $chair = new Chair([
                'barber_user_id' => $barberUserId,
                'display_name' => $name,
                'is_active' => true,
                'sort_order' => $order,
            ]);
            $chair->shop_id = $shop->id;
            $chair->save();
        }

        return $chair;
    }

    private function upsertService(Shop $shop, string $name, string $desc, int $minutes, int $price, int $deposit, int $order): Service
    {
        $service = Service::query()->where('shop_id', $shop->id)->where('name', $name)->first();
        if ($service === null) {
            $service = new Service([
                'name' => $name,
                'description' => $desc,
                'duration_minutes' => $minutes,
                'price_minor' => $price,
                'deposit_minor' => $deposit,
                'currency_code' => 'USD',
                'is_active' => true,
                'sort_order' => $order,
            ]);
            $service->shop_id = $shop->id;
            $service->save();
        }

        return $service;
    }
}
