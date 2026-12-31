<?php

namespace Database\Factories;

use App\Models\Chair;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Chair>
 */
class ChairFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shop_id' => Shop::factory(),
            'barber_user_id' => null,
            'display_name' => 'Chair '.fake()->numberBetween(1, 8),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
