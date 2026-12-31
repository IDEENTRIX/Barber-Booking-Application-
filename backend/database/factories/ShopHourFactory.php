<?php

namespace Database\Factories;

use App\Models\Shop;
use App\Models\ShopHour;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShopHour>
 */
class ShopHourFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shop_id' => Shop::factory(),
            'day_of_week' => fake()->numberBetween(0, 6),
            'open_time' => '09:00',
            'close_time' => '18:00',
            'is_closed' => false,
        ];
    }
}
