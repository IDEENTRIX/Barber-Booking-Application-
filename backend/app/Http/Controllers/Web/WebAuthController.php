<?php

namespace App\Http\Controllers\Web;

use App\Actions\RemoveShopAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\SmsOptOut;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class WebAuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email', ''))),
        ]);

        $credentials = $request->validate([
            'email' => ['required', 'string', 'email:rfc'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => __('auth.failed')])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()
            ->intended(route('web.bookings'))
            ->with('status', 'Signed in to your client portal.');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email', ''))),
            'phone_e164' => PhoneNumber::normalize((string) $request->input('phone_e164', '')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'phone_e164' => ['required', 'string', 'regex:/^\+[1-9]\d{6,14}$/'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
            'sms_opt_in' => ['sometimes', 'boolean'],
        ], [
            'phone_e164.regex' => PhoneNumber::validationMessage(),
        ]);

        $smsOptIn = $request->boolean('sms_opt_in', true);

        $user = new User([
            'name' => $data['name'],
            'email' => Str::lower((string) $data['email']),
            'phone_e164' => $data['phone_e164'],
            'password' => $data['password'],
            'preferred_timezone' => 'UTC',
            'sms_opt_in' => $smsOptIn,
            'sms_opted_out_at' => $smsOptIn ? null : now('UTC'),
        ]);
        $user->role = UserRole::Client;
        $user->save();

        if (! $smsOptIn && $user->phone_e164 !== null) {
            $this->syncPhoneOptOut($user->phone_e164, false);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('shops.index')->with('status', 'Account created. Welcome to BarberBook!');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc'],
        ]);

        Password::sendResetLink(['email' => Str::lower((string) $data['email'])]);

        return back()->with('status', 'If an account matches that email address, a password reset link has been sent.');
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email:rfc'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);
        $data['email'] = Str::lower((string) $data['email']);

        $status = Password::reset(
            $data,
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                $user->tokens()->delete();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => __($status)])->onlyInput('email');
        }

        return redirect()->route('web.login')->with('status', __($status));
    }

    public function showAccount(Request $request): View
    {
        return view('auth.account', ['user' => $request->user()]);
    }

    public function updateAccount(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $request->merge([
            'phone_e164' => PhoneNumber::normalize((string) $request->input('phone_e164', '')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone_e164' => ['required', 'string', 'regex:/^\+[1-9]\d{6,14}$/'],
            'preferred_timezone' => ['required', 'string', 'timezone'],
            'sms_opt_in' => ['sometimes', 'boolean'],
        ], [
            'phone_e164.regex' => PhoneNumber::validationMessage(),
        ]);

        $phoneChanged = $data['phone_e164'] !== $user->phone_e164;
        $smsOptIn = $request->boolean('sms_opt_in', false);

        $user->fill([
            'name' => $data['name'],
            'phone_e164' => $data['phone_e164'],
            'preferred_timezone' => $data['preferred_timezone'],
            'sms_opt_in' => $smsOptIn,
            'sms_opted_out_at' => $smsOptIn ? null : now('UTC'),
        ]);

        if ($phoneChanged) {
            $user->phone_verified_at = null;
        }

        $user->save();

        if ($user->phone_e164 !== null) {
            $this->syncPhoneOptOut($user->phone_e164, $smsOptIn);
        }

        return redirect()->route('web.account')->with('status', 'Account updated.');
    }

    public function deleteAccount(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        if (! Hash::check((string) $data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'The provided password is incorrect.']);
        }

        if ($user->isShopOwner()) {
            $ownedShop = $user->ownedShop()->first();
            if ($ownedShop !== null && app(RemoveShopAction::class)->getFutureActiveBookings($ownedShop)->isNotEmpty()) {
                return back()->withErrors([
                    'current_password' => 'Cannot delete a shop owner account while future active bookings exist. Please contact platform admin to safely close the shop and refund deposits first.',
                ]);
            }
        }

        if ($user->phone_e164 !== null) {
            $this->syncPhoneOptOut($user->phone_e164, false);
        }

        Auth::guard('web')->logout();
        $user->anonymizeAndSoftDelete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('shops.index')->with('status', 'Your account has been deleted.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('shops.index');
    }

    private function syncPhoneOptOut(string $phoneE164, bool $optedIn): void
    {
        SmsOptOut::query()->updateOrCreate(
            ['phone_e164' => $phoneE164],
            [
                'source' => 'user_settings',
                'opted_out_at' => $optedIn ? null : now('UTC'),
                'opted_in_at' => $optedIn ? now('UTC') : null,
            ],
        );
    }
}
