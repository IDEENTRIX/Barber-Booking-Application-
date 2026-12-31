<?php

namespace Database\Factories;

use App\Models\Shop;
use App\Models\ShopPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShopPhoto>
 */
class ShopPhotoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shop_id' => Shop::factory(),
            'disk' => 'public',
            'path' => 'shops/test/photo.jpg',
            'alt_text' => 'Barbershop interior',
            'is_cover' => false,
            'sort_order' => 0,
        ];
    }
}
