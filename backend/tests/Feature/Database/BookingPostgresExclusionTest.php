<?php

namespace Tests\Feature\Database;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\Service;
use App\Models\Shop;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookingPostgresExclusionTest extends TestCase
{
    use RefreshDatabase;

    public function test_postgres_exclusion_constraint_rejects_overlapping_active_bookings(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requires PostgreSQL with btree_gist extension (verified in Docker/CI).');
        }

        $shop = Shop::factory()->create();
        $chair = Chair::factory()->for($shop)->create();
        $service = Service::factory()->for($shop)->create();

        Booking::factory()->create([
            'shop_id' => $shop->id,
            'chair_id' => $chair->id,
            'service_id' => $service->id,
            'starts_at' => '2027-01-12T10:00:00Z',
            'ends_at' => '2027-01-12T10:30:00Z',
            'status' => BookingStatus::Booked,
        ]);

        $this->expectException(QueryException::class);

        Booking::factory()->create([
            'shop_id' => $shop->id,
            'chair_id' => $chair->id,
            'service_id' => $service->id,
            'starts_at' => '2027-01-12T10:15:00Z',
            'ends_at' => '2027-01-12T10:45:00Z',
            'status' => BookingStatus::PendingPayment,
        ]);
    }
}
