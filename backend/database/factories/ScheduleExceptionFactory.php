<?php

namespace Database\Factories;

use App\Models\ScheduleException;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleException>
 */
class ScheduleExceptionFactory extends Factory
{
    public function definition(): array
    {
        $start = now('UTC')->addDays(3)->setTime(9, 0);

        return [
            'shop_id' => Shop::factory(),
            'chair_id' => null,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHours(8),
            'is_closed' => true,
            'reason' => 'Holiday closure',
        ];
    }
}
