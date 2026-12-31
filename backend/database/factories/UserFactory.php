<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone_e164' => '+1'.fake()->numerify('##########'),
            'email_verified_at' => now(),
            'phone_verified_at' => null,
            'password' => static::$password ??= Hash::make('Password123'),
            'role' => UserRole::Client,
            'preferred_timezone' => 'UTC',
            'sms_opt_in' => true,
            'sms_opted_out_at' => null,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function client(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Client,
        ]);
    }

    public function barber(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Barber,
        ]);
    }

    public function shopOwner(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::ShopOwner,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Admin,
        ]);
    }

    public function smsOptedOut(): static
    {
        return $this->state(fn (array $attributes) => [
            'sms_opt_in' => false,
            'sms_opted_out_at' => now(),
        ]);
    }
}
