<?php

namespace Tests\Feature\Web;

use App\Enums\BookingStatus;
use App\Jobs\IssueDepositRefundJob;
use App\Jobs\SendBookingNotificationJob;
use App\Livewire\BookingFlow;
use App\Livewire\ShopSearch;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\Service;
use App\Models\Shop;
use App\Models\ShopHour;
use App\Models\Specialty;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\SpecialtySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class ClientWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SpecialtySeeder::class);
    }

    public function test_seo_pages_render_meta_and_json_ld_and_hide_unpublished(): void
    {
        $fade = Specialty::query()->where('slug', 'fade')->firstOrFail();
        $shop = Shop::factory()->create([
            'name' => 'Downtown Fade House',
            'slug' => 'downtown-fade-house',
            'city' => 'Austin',
            'is_published' => true,
        ]);
        $shop->specialties()->attach($fade);

        $draft = Shop::factory()->unpublished()->create(['slug' => 'hidden-draft-shop']);

        $this->get('/')
            ->assertOk()
            ->assertSee('BarberBook');

        $this->get('/cities/austin')
            ->assertOk()
            ->assertSee('Barbershops in Austin')
            ->assertSee('Downtown Fade House');

        $this->get("/shops/{$shop->slug}")
            ->assertOk()
            ->assertSee('application/ld+json', false)
            ->assertSee('BarberShop', false)
            ->assertSee('Downtown Fade House');

        $this->get("/shops/{$draft->slug}")->assertNotFound();
    }

    public function test_livewire_shop_search_filters_by_city_and_specialty(): void
    {
        $fade = Specialty::query()->where('slug', 'fade')->firstOrFail();
        $beard = Specialty::query()->where('slug', 'beard')->firstOrFail();

        $s1 = Shop::factory()->create(['name' => 'Fade Masters', 'city' => 'Austin', 'is_published' => true]);
        $s1->specialties()->attach($fade);

        $s2 = Shop::factory()->create(['name' => 'Beard Bros', 'city' => 'Austin', 'is_published' => true]);
        $s2->specialties()->attach($beard);

        Livewire::test(ShopSearch::class)
            ->set('city', 'austin')
            ->set('specialty', 'fade')
            ->assertSee('Fade Masters')
            ->assertDontSee('Beard Bros');
    }

    public function test_livewire_booking_flow_creates_hold_for_authenticated_client(): void
    {
        CarbonImmutable::setTestNow('2027-01-10T12:00:00Z');
        config(['services.stripe.secret' => '']);

        $shop = Shop::factory()->create(['timezone' => 'UTC', 'is_published' => true]);
        $chair = Chair::factory()->for($shop)->create(['display_name' => 'Chair 1']);
        $service = Service::factory()->for($shop)->create([
            'duration_minutes' => 30,
            'deposit_minor' => 1500,
        ]);
        // Monday 2027-01-11
        ShopHour::factory()->for($shop)->create([
            'day_of_week' => 1,
            'open_time' => '09:00',
            'close_time' => '11:00',
            'is_closed' => false,
        ]);

        $client = User::factory()->client()->create();
        $this->actingAs($client);

        $slotKey = "{$chair->id}|2027-01-11T09:00:00Z";

        Livewire::test(BookingFlow::class, ['shop' => $shop])
            ->set('serviceId', $service->id)
            ->set('date', '2027-01-11')
            ->call('selectSlot', $slotKey)
            ->call('submitHold')
            ->assertSet('errorMessage', null)
            ->assertSee('Slot held:');

        $this->assertDatabaseHas('bookings', [
            'shop_id' => $shop->id,
            'chair_id' => $chair->id,
            'client_user_id' => $client->id,
            'status' => BookingStatus::PendingPayment->value,
        ]);

        CarbonImmutable::setTestNow();
    }

    public function test_my_bookings_requires_auth_and_client_can_cancel(): void
    {
        Queue::fake();

        $this->get('/my-bookings')->assertRedirect('/login');

        $client = User::factory()->client()->create();
        $otherClient = User::factory()->client()->create();

        $booking = Booking::factory()->create([
            'client_user_id' => $client->id,
            'status' => BookingStatus::Booked,
            'deposit_minor_snapshot' => 1500,
        ]);
        $otherBooking = Booking::factory()->create([
            'client_user_id' => $otherClient->id,
            'status' => BookingStatus::Booked,
        ]);

        $this->actingAs($client)
            ->get('/my-bookings')
            ->assertOk()
            ->assertSee($booking->booking_ref)
            ->assertDontSee($otherBooking->booking_ref);

        // Cannot cancel another client's booking
        $this->actingAs($client)
            ->post("/my-bookings/{$otherBooking->booking_ref}/cancel")
            ->assertForbidden();

        // Can cancel own booking
        $this->actingAs($client)
            ->post("/my-bookings/{$booking->booking_ref}/cancel")
            ->assertRedirect('/my-bookings');

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        Queue::assertPushed(IssueDepositRefundJob::class, 1);
        Queue::assertPushed(SendBookingNotificationJob::class, 4);
    }
}
