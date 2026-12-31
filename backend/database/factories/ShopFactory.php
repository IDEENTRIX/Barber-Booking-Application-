<?php

namespace Database\Factories;

use App\Enums\StripeOnboardingStatus;
use App\Enums\SubscriptionPlanType;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Shop>
 */
class ShopFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->company().' Barbershop';

        return [
            'owner_id' => User::factory()->shopOwner(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 99999),
            'description' => fake()->sentence(12),
            'address_line1' => fake()->streetAddress(),
            'address_line2' => null,
            'city' => fake()->city(),
            'region' => fake()->state(),
            'postal_code' => fake()->postcode(),
            'country_code' => 'US',
            'latitude' => fake()->latitude(25, 48),
            'longitude' => fake()->longitude(-122, -70),
            'timezone' => 'America/New_York',
            'currency_code' => 'USD',
            'stripe_onboarding_status' => StripeOnboardingStatus::NotStarted,
            'charges_enabled' => false,
            'payouts_enabled' => false,
            'free_cancellation_cutoff_minutes' => null,
            'subscription_plan_type' => SubscriptionPlanType::None,
            'is_published' => true,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn (): array => ['is_published' => false]);
    }
}
