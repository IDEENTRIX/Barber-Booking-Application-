<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use App\Models\SmsOptOut;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_register_and_receives_token_and_client_role(): void
    {
        $response = $this->postJson('/api/v1/auth/register/client', [
            'name' => 'Alex Rivera',
            'email' => 'ALEX@EXAMPLE.COM',
            'phone_e164' => '+15551234567',
            'password' => 'StrongPass1',
            'password_confirmation' => 'StrongPass1',
            'preferred_timezone' => 'America/New_York',
            'role' => 'admin', // Attempted privilege escalation must be ignored
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'phone_e164', 'role', 'preferred_timezone', 'sms_opt_in']])
            ->assertJsonPath('user.email', 'alex@example.com')
            ->assertJsonPath('user.role', UserRole::Client->value)
            ->assertJsonPath('user.sms_opt_in', true);

        $this->assertDatabaseHas('users', [
            'email' => 'alex@example.com',
            'role' => UserRole::Client->value,
        ]);
    }

    public function test_barber_registration_creates_shop_owner_role(): void
    {
        $response = $this->postJson('/api/v1/auth/register/barber', [
            'name' => 'Marcus Cole',
            'email' => 'marcus@example.com',
            'phone_e164' => '+15557654321',
            'password' => 'StrongPass1',
            'password_confirmation' => 'StrongPass1',
            'sms_opt_in' => false,
            'role' => 'admin', // Ignored
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.role', UserRole::ShopOwner->value)
            ->assertJsonPath('user.sms_opt_in', false);

        $this->assertDatabaseHas('sms_opt_outs', [
            'phone_e164' => '+15557654321',
            'source' => 'user_settings',
        ]);
    }

    public function test_registration_rejects_invalid_phone_and_weak_password(): void
    {
        $response = $this->postJson('/api/v1/auth/register/client', [
            'name' => 'Bad Input',
            'email' => 'bad@example.com',
            'phone_e164' => '555-1234',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['phone_e164', 'password']);
    }

    public function test_registration_normalizes_ten_digit_us_phone_on_api_and_web(): void
    {
        $api = $this->postJson('/api/v1/auth/register/client', [
            'name' => 'Sam Taylor',
            'email' => 'sam@example.com',
            'phone_e164' => '(888) 777-9990',
            'password' => 'StrongPass1',
            'password_confirmation' => 'StrongPass1',
        ]);

        $api->assertCreated()
            ->assertJsonPath('user.phone_e164', '+18887779990');

        $web = $this->post('/register', [
            'name' => 'Jorden Lee',
            'email' => 'jorden-test@example.com',
            'phone_e164' => '8887779990',
            'password' => 'StrongPass1',
            'password_confirmation' => 'StrongPass1',
            'sms_opt_in' => '1',
        ]);

        $web->assertRedirect(route('shops.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'jorden-test@example.com',
            'phone_e164' => '+18887779990',
        ]);
    }

    public function test_user_can_login_and_logout_revokes_token(): void
    {
        $user = User::factory()->create([
            'email' => 'client@example.com',
            'password' => 'Password123',
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'client@example.com',
            'password' => 'Password123',
            'device_name' => 'iphone-test',
        ]);

        $login->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'email', 'role']]);

        $token = (string) $login->json('token');

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_login_fails_with_wrong_password_and_is_rate_limited(): void
    {
        User::factory()->create([
            'email' => 'ratelimit@example.com',
            'password' => 'Password123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'ratelimit@example.com',
                'password' => 'WrongPass1',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'ratelimit@example.com',
            'password' => 'WrongPass1',
        ])->assertTooManyRequests();
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_user_can_update_profile_sync_sms_opt_out_and_cannot_escalate_role(): void
    {
        $user = User::factory()->client()->create([
            'phone_e164' => '+15550001111',
            'phone_verified_at' => now(),
            'sms_opt_in' => true,
        ]);

        Sanctum::actingAs($user);

        $response = $this->patchJson('/api/v1/me', [
            'name' => 'Updated Name',
            'phone_e164' => '+15550002222',
            'preferred_timezone' => 'Europe/London',
            'sms_opt_in' => false,
            'role' => 'admin',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.phone_e164', '+15550002222')
            ->assertJsonPath('data.preferred_timezone', 'Europe/London')
            ->assertJsonPath('data.sms_opt_in', false)
            ->assertJsonPath('data.phone_verified_at', null)
            ->assertJsonPath('data.role', UserRole::Client->value);

        $optOut = SmsOptOut::query()->where('phone_e164', '+15550002222')->first();
        $this->assertNotNull($optOut);
        $this->assertTrue($optOut->isOptedOut());

        $this->patchJson('/api/v1/me', ['sms_opt_in' => true])
            ->assertOk()
            ->assertJsonPath('data.sms_opt_in', true);

        $optOut->refresh();
        $this->assertFalse($optOut->isOptedOut());
    }

    public function test_password_reset_flow_and_token_revocation(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'reset@example.com',
            'password' => 'OldPass123',
        ]);
        $user->createToken('existing-device');

        // Generic response for both unknown and known emails (no enumeration)
        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'unknown@example.com',
        ])->assertOk();

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'reset@example.com',
        ])->assertOk();

        Notification::assertSentTo($user, ResetPasswordNotification::class);

        $resetToken = Password::createToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $resetToken,
            'email' => 'reset@example.com',
            'password' => 'NewPass123',
            'password_confirmation' => 'NewPass123',
        ])->assertOk();

        $user->refresh();
        $this->assertTrue(Hash::check('NewPass123', $user->password));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_in_app_account_deletion_requires_password_anonymizes_and_revokes_tokens(): void
    {
        $user = User::factory()->create([
            'email' => 'bye@example.com',
            'phone_e164' => '+15559998888',
            'password' => 'Password123',
        ]);
        $user->createToken('phone');

        Sanctum::actingAs($user);

        $this->deleteJson('/api/v1/me', [
            'current_password' => 'WrongPassword',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);

        $this->deleteJson('/api/v1/me', [
            'current_password' => 'Password123',
        ])->assertNoContent();

        $this->assertSoftDeleted('users', ['id' => $user->id]);

        $deleted = User::withTrashed()->findOrFail($user->id);
        $this->assertSame('Deleted User', $deleted->name);
        $this->assertNotSame('bye@example.com', $deleted->email);
        $this->assertNull($deleted->phone_e164);
        $this->assertFalse($deleted->sms_opt_in);
        $this->assertSame(0, $deleted->tokens()->count());

        $this->postJson('/api/v1/auth/login', [
            'email' => 'bye@example.com',
            'password' => 'Password123',
        ])->assertUnprocessable();
    }
}
