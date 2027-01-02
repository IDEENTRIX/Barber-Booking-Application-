<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\RemoveShopAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DeleteAccountRequest;
use App\Http\Requests\Api\V1\ForgotPasswordRequest;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Requests\Api\V1\RegisterBarberRequest;
use App\Http\Requests\Api\V1\RegisterClientRequest;
use App\Http\Requests\Api\V1\ResetPasswordRequest;
use App\Http\Requests\Api\V1\UpdateProfileRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\SmsOptOut;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function registerClient(RegisterClientRequest $request): JsonResponse
    {
        return $this->registerWithRole($request, UserRole::Client);
    }

    public function registerBarber(RegisterBarberRequest $request): JsonResponse
    {
        return $this->registerWithRole($request, UserRole::ShopOwner);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        /** @var array{email: string, password: string, device_name?: string} $data */
        $data = $request->validated();

        $user = User::query()
            ->where('email', Str::lower($data['email']))
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        $token = $user->createToken($data['device_name'] ?? 'api')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => new UserResource($user),
        ]);
    }

    public function logout(Request $request): Response
    {
        $bearerToken = $request->bearerToken();

        if ($bearerToken !== null && $bearerToken !== '') {
            PersonalAccessToken::findToken($bearerToken)?->delete();
        }

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('view', $user);

        return new UserResource($user);
    }

    public function updateMe(UpdateProfileRequest $request): UserResource
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('update', $user);

        /** @var array<string, mixed> $data */
        $data = $request->validated();

        $phoneChanged = array_key_exists('phone_e164', $data) && $data['phone_e164'] !== $user->phone_e164;
        $user->fill($data);

        if ($phoneChanged) {
            $user->phone_verified_at = null;
        }

        if (array_key_exists('sms_opt_in', $data)) {
            $smsOptIn = (bool) $data['sms_opt_in'];
            $user->sms_opted_out_at = $smsOptIn ? null : now();

            if ($user->phone_e164 !== null) {
                $this->syncPhoneOptOut($user->phone_e164, $smsOptIn);
            }
        }

        $user->save();

        return new UserResource($user);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        /** @var array{email: string} $data */
        $data = $request->validated();

        Password::sendResetLink(['email' => Str::lower($data['email'])]);

        return response()->json([
            'message' => 'If an account matches that email address, a password reset link has been sent.',
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        /** @var array{token: string, email: string, password: string} $data */
        $data = $request->validated();
        $data['email'] = Str::lower($data['email']);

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
            return response()->json([
                'message' => __($status),
            ], 422);
        }

        return response()->json([
            'message' => __($status),
        ]);
    }

    public function deleteAccount(DeleteAccountRequest $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('delete', $user);

        /** @var array{current_password: string} $data */
        $data = $request->validated();

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The provided password is incorrect.'],
            ]);
        }

        if ($user->isShopOwner()) {
            $ownedShop = $user->ownedShop()->first();
            if ($ownedShop !== null && app(RemoveShopAction::class)->getFutureActiveBookings($ownedShop)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'account' => ['Cannot delete a shop owner account while future active bookings exist. Please contact platform admin to safely close the shop and refund deposits first.'],
                ]);
            }
        }

        if ($user->phone_e164 !== null) {
            $this->syncPhoneOptOut($user->phone_e164, false);
        }

        $user->anonymizeAndSoftDelete();

        return response()->noContent();
    }

    private function registerWithRole(RegisterClientRequest $request, UserRole $role): JsonResponse
    {
        /** @var array<string, mixed> $data */
        $data = $request->validated();

        $smsOptIn = isset($data['sms_opt_in']) ? (bool) $data['sms_opt_in'] : true;

        $user = new User([
            'name' => $data['name'],
            'email' => Str::lower((string) $data['email']),
            'phone_e164' => $data['phone_e164'],
            'password' => $data['password'],
            'preferred_timezone' => $data['preferred_timezone'] ?? 'UTC',
            'sms_opt_in' => $smsOptIn,
            'sms_opted_out_at' => $smsOptIn ? null : now(),
        ]);

        // Role is never mass-assigned from request input.
        $user->role = $role;
        $user->save();

        if (! $smsOptIn && $user->phone_e164 !== null) {
            $this->syncPhoneOptOut($user->phone_e164, false);
        }

        $deviceName = isset($data['device_name']) ? (string) $data['device_name'] : 'api';
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => new UserResource($user),
        ], 201);
    }

    private function syncPhoneOptOut(string $phoneE164, bool $optedIn): void
    {
        SmsOptOut::query()->updateOrCreate(
            ['phone_e164' => $phoneE164],
            [
                'source' => 'user_settings',
                'opted_out_at' => $optedIn ? null : now(),
                'opted_in_at' => $optedIn ? now() : null,
            ],
        );
    }
}
