<?php

namespace Tests\Feature;

use App\Contracts\StripeGatewayInterface;
use App\Enums\BookingStatus;
use App\Livewire\BookingFlow;
use App\Models\Chair;
use App\Models\Service;
use App\Models\Shop;
use App\Models\ShopHour;
use App\Models\SmsOptOut;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Laravel\Horizon\Horizon;
use Livewire\Livewire;
use Tests\TestCase;

class GapFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_duplicate_route_is_ignored(): void
    {
        $uris = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route): string => $route->uri())
            ->all();

        $this->assertContains('api/v1/webhooks/stripe/cashier', $uris);
        $this->assertNotContains('stripe/webhook', $uris);
    }

    public function test_horizon_gate_allows_only_admins(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->shopOwner()->create();
        $client = User::factory()->client()->create();

        $req = request();

        $req->setUserResolver(fn () => $admin);
        $this->assertTrue(Horizon::check($req));

        $req->setUserResolver(fn () => $owner);
        $this->assertFalse(Horizon::check($req));

        $req->setUserResolver(fn () => $client);
        $this->assertFalse(Horizon::check($req));
    }

    public function test_client_web_forgot_and_reset_password_flow(): void
    {
        Notification::fake();

        $user = User::factory()->client()->create([
            'email' => 'webreset@example.com',
            'password' => 'OldPass123',
        ]);
        $user->createToken('mobile-device');

        $this->post('/forgot-password', ['email' => 'webreset@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class);

        $token = Password::createToken($user);

        $this->get("/reset-password/{$token}?email=webreset@example.com")->assertOk();

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'webreset@example.com',
            'password' => 'NewWebPass1',
            'password_confirmation' => 'NewWebPass1',
        ])->assertRedirect('/login');

        $user->refresh();
        $this->assertTrue(Hash::check('NewWebPass1', $user->password));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_client_web_account_sms_opt_out_and_deletion(): void
    {
        $user = User::factory()->client()->create([
            'phone_e164' => '+15557778888',
            'password' => 'Password123',
            'sms_opt_in' => true,
        ]);

        $this->actingAs($user)
            ->get('/account')
            ->assertOk();

        $this->actingAs($user)
            ->patch('/account', [
                'name' => 'Renamed Client',
                'phone_e164' => '+15557778888',
                'preferred_timezone' => 'America/Chicago',
            ])
            ->assertRedirect('/account');

        $this->assertSame('Renamed Client', $user->fresh()->name);
        $this->assertFalse($user->fresh()->sms_opt_in);
        $this->assertTrue(SmsOptOut::query()->where('phone_e164', '+15557778888')->firstOrFail()->isOptedOut());

        $this->actingAs($user)
            ->delete('/account', ['current_password' => 'WrongPass'])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->delete('/account', ['current_password' => 'Password123'])
            ->assertRedirect('/');

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertGuest();
    }

    public function test_barber_filament_new_pages_and_first_time_shop_setup_render(): void
    {
        $newOwner = User::factory()->shopOwner()->create();
        $this->actingAs($newOwner, 'barber')->get('/barber/shop-settings-page')->assertOk();

        $owner = User::factory()->shopOwner()->create();
        Shop::factory()->for($owner, 'owner')->create();

        $this->actingAs($owner, 'barber')->get('/barber')->assertOk();
        $this->actingAs($owner, 'barber')->get('/barber/hours-page')->assertOk();
        $this->actingAs($owner, 'barber')->get('/barber/schedule-exceptions')->assertOk();
        $this->actingAs($owner, 'barber')->get('/barber/shop-photos')->assertOk();
    }

    public function test_booking_flow_renders_stripe_elements_when_configured(): void
    {
        CarbonImmutable::setTestNow('2027-01-10T12:00:00Z');
        config([
            'services.stripe.key' => 'pk_test_example',
            'services.stripe.secret' => 'sk_test_example',
        ]);

        $this->app->instance(StripeGatewayInterface::class, new class implements StripeGatewayInterface
        {
            public function createPaymentIntent(array $params, string $idempotencyKey): array
            {
                return ['id' => 'pi_web_1', 'client_secret' => 'pi_web_1_secret_xyz', 'status' => 'requires_payment_method'];
            }

            public function createRefund(array $params, string $idempotencyKey): array
            {
                return ['id' => 're_1', 'status' => 'succeeded', 'failure_reason' => null];
            }

            public function createTransfer(array $params, string $idempotencyKey): array
            {
                return ['id' => 'tr_1'];
            }

            public function createExpressAccount(array $params, string $idempotencyKey): array
            {
                return ['id' => 'acct_1'];
            }

            public function createAccountLink(string $accountId, string $returnUrl, string $refreshUrl): array
            {
                return ['url' => 'https://connect.stripe.com/test'];
            }

            public function constructWebhookEvent(string $rawPayload, string $signatureHeader, string $secret): array
            {
                return [];
            }
        });

        $shop = Shop::factory()->create(['timezone' => 'UTC', 'is_published' => true]);
        $chair = Chair::factory()->for($shop)->create();
        $service = Service::factory()->for($shop)->create(['duration_minutes' => 30, 'deposit_minor' => 1500]);
        ShopHour::factory()->for($shop)->create([
            'day_of_week' => 1,
            'open_time' => '09:00',
            'close_time' => '11:00',
            'is_closed' => false,
        ]);

        $client = User::factory()->client()->create();
        $this->actingAs($client);

        $this->get("/shops/{$shop->slug}")
            ->assertOk()
            ->assertSee('js.stripe.com/v3/', false);

        Livewire::test(BookingFlow::class, ['shop' => $shop])
            ->set('serviceId', $service->id)
            ->set('date', '2027-01-11')
            ->call('selectSlot', "{$chair->id}|2027-01-11T09:00:00Z")
            ->call('submitHold')
            ->assertSee('stripe-payment-element', false)
            ->assertSee('pi_web_1_secret_xyz', false);

        $this->assertDatabaseHas('bookings', [
            'shop_id' => $shop->id,
            'status' => BookingStatus::PendingPayment->value,
        ]);

        CarbonImmutable::setTestNow();
    }
}
