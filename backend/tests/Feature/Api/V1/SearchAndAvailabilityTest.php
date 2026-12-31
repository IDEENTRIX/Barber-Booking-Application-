<?php

namespace Tests\Feature\Api\V1;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\ScheduleException;
use App\Models\Service;
use App\Models\Shop;
use App\Models\ShopHour;
use App\Models\Specialty;
use Carbon\CarbonImmutable;
use Database\Seeders\SpecialtySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchAndAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SpecialtySeeder::class);
    }

    public function test_search_filters_by_city_and_specialty_and_hides_unpublished(): void
    {
        $fade = Specialty::query()->where('slug', 'fade')->firstOrFail();
        $beard = Specialty::query()->where('slug', 'beard')->firstOrFail();

        $austinFade = Shop::factory()->create(['city' => 'Austin', 'name' => 'Austin Fade Club', 'is_published' => true]);
        $austinFade->specialties()->attach($fade);

        $austinBeard = Shop::factory()->create(['city' => 'Austin', 'name' => 'Austin Beard Bar', 'is_published' => true]);
        $austinBeard->specialties()->attach($beard);

        $dallasFade = Shop::factory()->create(['city' => 'Dallas', 'name' => 'Dallas Fade Co', 'is_published' => true]);
        $dallasFade->specialties()->attach($fade);

        $draftAustinFade = Shop::factory()->unpublished()->create(['city' => 'Austin', 'name' => 'Draft Shop']);
        $draftAustinFade->specialties()->attach($fade);

        $this->getJson('/api/v1/shops?city=austin&specialty=fade')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Austin Fade Club');

        $this->getJson('/api/v1/shops?city=Austin')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/shops?specialty=fade')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_availability_respects_hours_exceptions_and_active_bookings(): void
    {
        CarbonImmutable::setTestNow('2027-01-10T12:00:00Z');
        config(['barberflow.slot_step_minutes' => 30]);

        $shop = Shop::factory()->create([
            'slug' => 'slot-test-shop',
            'timezone' => 'UTC',
            'is_published' => true,
        ]);
        $chair1 = Chair::factory()->for($shop)->create(['display_name' => 'Chair 1']);
        $service = Service::factory()->for($shop)->create(['duration_minutes' => 30]);

        // Monday 2027-01-11 (day_of_week = 1): 09:00 - 11:00
        ShopHour::factory()->for($shop)->create([
            'day_of_week' => 1,
            'open_time' => '09:00',
            'close_time' => '11:00',
            'is_closed' => false,
        ]);

        // Block 09:30 - 10:00 with exception
        ScheduleException::factory()->for($shop)->create([
            'chair_id' => $chair1->id,
            'starts_at' => '2027-01-11T09:30:00Z',
            'ends_at' => '2027-01-11T10:00:00Z',
            'is_closed' => true,
        ]);

        // Active booking blocks 10:00 - 10:30
        Booking::factory()->create([
            'shop_id' => $shop->id,
            'chair_id' => $chair1->id,
            'service_id' => $service->id,
            'starts_at' => '2027-01-11T10:00:00Z',
            'ends_at' => '2027-01-11T10:30:00Z',
            'status' => BookingStatus::Booked,
        ]);

        // Cancelled booking at 10:30 - 11:00 must NOT block slot
        Booking::factory()->create([
            'shop_id' => $shop->id,
            'chair_id' => $chair1->id,
            'service_id' => $service->id,
            'starts_at' => '2027-01-11T10:30:00Z',
            'ends_at' => '2027-01-11T11:00:00Z',
            'status' => BookingStatus::Cancelled,
        ]);

        $response = $this->getJson("/api/v1/shops/{$shop->slug}/availability?service_id={$service->id}&date=2027-01-11");

        $response->assertOk();
        $starts = array_column((array) $response->json('slots'), 'starts_at');

        $this->assertSame([
            '2027-01-11T09:00:00Z',
            '2027-01-11T10:30:00Z',
        ], $starts);

        CarbonImmutable::setTestNow();
    }

    public function test_dst_spring_forward_skips_nonexistent_hour(): void
    {
        // In America/New_York, 2027-03-14 jumps from 01:59 EST (-05:00) to 03:00 EDT (-04:00)
        CarbonImmutable::setTestNow('2027-03-10T12:00:00Z');
        config(['barberflow.slot_step_minutes' => 30]);

        $shop = Shop::factory()->create([
            'slug' => 'dst-spring-shop',
            'timezone' => 'America/New_York',
            'is_published' => true,
        ]);
        Chair::factory()->for($shop)->create();
        $service = Service::factory()->for($shop)->create(['duration_minutes' => 30]);

        // Sunday = 0
        ShopHour::factory()->for($shop)->create([
            'day_of_week' => 0,
            'open_time' => '01:00',
            'close_time' => '04:00',
            'is_closed' => false,
        ]);

        $response = $this->getJson("/api/v1/shops/{$shop->slug}/availability?service_id={$service->id}&date=2027-03-14");
        $response->assertOk();

        $slots = (array) $response->json('slots');
        $startsUtc = array_column($slots, 'starts_at');
        $startsLocal = array_column($slots, 'local_starts_at');

        // 01:00 EST (06:00Z), 01:30 EST (06:30Z), 03:00 EDT (07:00Z), 03:30 EDT (07:30Z)
        $this->assertSame([
            '2027-03-14T06:00:00Z',
            '2027-03-14T06:30:00Z',
            '2027-03-14T07:00:00Z',
            '2027-03-14T07:30:00Z',
        ], $startsUtc);

        foreach ($startsLocal as $local) {
            $this->assertStringNotContainsString('T02:', (string) $local);
        }

        CarbonImmutable::setTestNow();
    }

    public function test_dst_fall_back_produces_distinct_utc_slots_for_repeated_hour(): void
    {
        // In America/New_York, 2027-11-07 falls back from 01:59 EDT (-04:00) to 01:00 EST (-05:00)
        CarbonImmutable::setTestNow('2027-11-01T12:00:00Z');
        config(['barberflow.slot_step_minutes' => 30]);

        $shop = Shop::factory()->create([
            'slug' => 'dst-fall-shop',
            'timezone' => 'America/New_York',
            'is_published' => true,
        ]);
        Chair::factory()->for($shop)->create();
        $service = Service::factory()->for($shop)->create(['duration_minutes' => 30]);

        ShopHour::factory()->for($shop)->create([
            'day_of_week' => 0,
            'open_time' => '00:30',
            'close_time' => '02:30',
            'is_closed' => false,
        ]);

        $response = $this->getJson("/api/v1/shops/{$shop->slug}/availability?service_id={$service->id}&date=2027-11-07");
        $response->assertOk();

        $slots = (array) $response->json('slots');
        $startsUtc = array_column($slots, 'starts_at');
        $startsLocal = array_column($slots, 'local_starts_at');

        // 00:30 EDT (04:30Z), 01:00 EDT (05:00Z), 01:30 EDT (05:30Z), 01:00 EST (06:00Z), 01:30 EST (06:30Z), 02:00 EST (07:00Z)
        $this->assertSame([
            '2027-11-07T04:30:00Z',
            '2027-11-07T05:00:00Z',
            '2027-11-07T05:30:00Z',
            '2027-11-07T06:00:00Z',
            '2027-11-07T06:30:00Z',
            '2027-11-07T07:00:00Z',
        ], $startsUtc);

        $this->assertContains('2027-11-07T01:30:00-04:00', $startsLocal);
        $this->assertContains('2027-11-07T01:30:00-05:00', $startsLocal);

        CarbonImmutable::setTestNow();
    }
}
