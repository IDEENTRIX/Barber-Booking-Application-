<?php

namespace Database\Seeders;

use App\Models\Specialty;
use Illuminate\Database\Seeder;

class SpecialtySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['slug' => 'fade', 'name' => 'Fade', 'sort_order' => 1],
            ['slug' => 'waves', 'name' => 'Waves', 'sort_order' => 2],
            ['slug' => 'beard', 'name' => 'Beard', 'sort_order' => 3],
            ['slug' => 'shave', 'name' => 'Shave', 'sort_order' => 4],
        ];

        foreach ($items as $item) {
            Specialty::query()->updateOrCreate(
                ['slug' => $item['slug']],
                ['name' => $item['name'], 'sort_order' => $item['sort_order']],
            );
        }
    }
}
