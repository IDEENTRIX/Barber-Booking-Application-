<?php

namespace Tests\Feature\Filament;

use App\Actions\RemoveShopAction;
use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Filament\Barber\Resources\BookingResource as BarberBookingResource;
use App\Jobs\IssueDepositRefundJob;
use App\Jobs\SendBookingNotificationJob;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\PlatformAuditLog;
use App\Models\Service;
use App\Models\Shop;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class FilamentPanelsAndAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_panel_access_control_enforces_roles(): void
    {
        $client = User::factory()->client()->create();
        $barber = User::factory()->barber()->create();
        $owner = User::factory()->shopOwner()->create();
        $admin = User::factory()->admin()->create();

        Shop::factory()->for($owner, 'owner')->create();

        $this->actingAs($client, 'admin')->get('/admin')->assertForbidden();
        $this->actingAs($client, 'barber')->get('/barber')->assertForbidden();

        $this->actingAs($barber, 'admin')->get('/admin')->assertForbidden();
        $this->actingAs($barber, 'barber')->get('/barber')->assertOk();

        $this->actingAs($owner, 'admin')->get('/admin')->assertForbidden();
        $this->actingAs($owner, 'barber')->get('/barber')->assertOk();
        $this->actingAs($owner, 'barber')->get('/barber/billing-page')->assertOk();
        $this->actingAs($owner, 'barber')->get('/barber/shop-settings-page')->assertOk();

        $this->actingAs($admin, 'barber')->get('/barber')->assertForbidden();
        $this->actingAs($admin, 'admin')->get('/admin')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin/shops')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin/bookings')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin/deposit-ledger-entries')->assertOk();
    }

    public function test_client_barber_and_admin_sessions_are_completely_isolated(): void
    {
        $client = User::factory()->client()->create();
        $owner = User::factory()->shopOwner()->create();
        $admin = User::factory()->admin()->create();
        Shop::factory()->for($owner, 'owner')->create();

        // All 3 roles logged in simultaneously on their own guard
        $this->actingAs($client, 'web');
        $this->actingAs($owner, 'barber');
        $this->actingAs($admin, 'admin');

        $this->get('/my-bookings')->assertOk();
        $this->get('/barber')->assertOk();
        $this->get('/admin')->assertOk();

        // Logging out of Client (web) must NOT log out Barber or Admin
        $this->post('/logout')->assertRedirect('/');

        $this->assertFalse(auth('web')->check());
        $this->assertTrue(auth('barber')->check());
        $this->assertTrue(auth('admin')->check());
        $this->get('/my-bookings')->assertRedirect('/login');
        $this->get('/barber')->assertOk();
        $this->get('/admin')->assertOk();

        // Logging out of Barber must NOT log out Admin
        $this->post('/barber/logout');
        $this->assertFalse(auth('barber')->check());
        $this->assertTrue(auth('admin')->check());
        $this->get('/barber')->assertRedirect('/barber/login');
        $this->get('/admin')->assertOk();
    }

    public function test_barber_panel_booking_query_is_isolated_per_shop(): void
    {
        $ownerA = User::factory()->shopOwner()->create();
        $shopA = Shop::factory()->for($ownerA, 'owner')->create();
        $bookingA = Booking::factory()->create(['shop_id' => $shopA->id]);

        $ownerB = User::factory()->shopOwner()->create();
        $shopB = Shop::factory()->for($ownerB, 'owner')->create();
        Booking::factory()->create(['shop_id' => $shopB->id]);

        Filament::setCurrentPanel(Filament::getPanel('barber'));
        $this->actingAs($ownerA, 'barber');

        $ids = BarberBookingResource::getEloquentQuery()->pluck('id')->all();
        $this->assertSame([$bookingA->id], $ids);
    }

    public function test_admin_safe_shop_removal_lists_cancels_refunds_audits_and_soft_deletes(): void
    {
        Queue::fake();

        $admin = User::factory()->admin()->create();
        $shop = Shop::factory()->create(['is_published' => true]);
        $chair = Chair::factory()->for($shop)->create();
        $service = Service::factory()->for($shop)->create(['deposit_minor' => 2000]);

        $future1 = Booking::factory()->create([
            'shop_id' => $shop->id,
            'chair_id' => $chair->id,
            'service_id' => $service->id,
            'starts_at' => now('UTC')->addDays(3),
            'ends_at' => now('UTC')->addDays(3)->addMinutes(30),
            'status' => BookingStatus::Booked,
            'deposit_status' => DepositStatus::Paid,
            'deposit_minor_snapshot' => 2000,
        ]);

        $future2 = Booking::factory()->create([
            'shop_id' => $shop->id,
            'chair_id' => $chair->id,
            'service_id' => $service->id,
            'starts_at' => now('UTC')->addDays(5),
            'ends_at' => now('UTC')->addDays(5)->addMinutes(30),
            'status' => BookingStatus::Confirmed,
            'deposit_status' => DepositStatus::Paid,
            'deposit_minor_snapshot' => 2000,
        ]);

        // Past booking should NOT be cancelled or refunded
        $past = Booking::factory()->create([
            'shop_id' => $shop->id,
            'chair_id' => $chair->id,
            'service_id' => $service->id,
            'starts_at' => now('UTC')->subDays(2),
            'ends_at' => now('UTC')->subDays(2)->addMinutes(30),
            'status' => BookingStatus::Completed,
        ]);

        $action = app(RemoveShopAction::class);

        $upcoming = $action->getFutureActiveBookings($shop);
        $this->assertCount(2, $upcoming);

        $result = $action->execute($shop, $admin, 'Policy violation');

        $this->assertSame(2, $result['cancelled_count']);
        $this->assertSame(2, $result['refunded_count']);
        $this->assertSame(BookingStatus::Cancelled, $future1->fresh()->status);
        $this->assertSame(BookingStatus::Cancelled, $future2->fresh()->status);
        $this->assertSame(BookingStatus::Completed, $past->fresh()->status);

        $this->assertSoftDeleted('shops', ['id' => $shop->id]);
        $this->assertFalse(Shop::withTrashed()->findOrFail($shop->id)->is_published);

        Queue::assertPushed(IssueDepositRefundJob::class, 2);
        Queue::assertPushed(SendBookingNotificationJob::class, 8); // 2 bookings x 2 recipients x 2 channels

        $this->assertSame(1, PlatformAuditLog::query()->where('action', 'shop_removed')->where('subject_id', $shop->id)->count());
    }
}
