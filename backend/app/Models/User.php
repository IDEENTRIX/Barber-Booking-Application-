<?php

namespace App\Models;

use App\Enums\UserRole;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone_e164
 * @property string $password
 * @property UserRole $role
 * @property string $preferred_timezone
 * @property bool $sms_opt_in
 * @property Carbon|CarbonImmutable|null $sms_opted_out_at
 * @property Carbon|CarbonImmutable|null $email_verified_at
 * @property Carbon|CarbonImmutable|null $phone_verified_at
 * @property Carbon|CarbonImmutable|null $created_at
 * @property Carbon|CarbonImmutable|null $updated_at
 * @property Carbon|CarbonImmutable|null $deleted_at
 */
#[Fillable([
    'name',
    'email',
    'phone_e164',
    'password',
    'preferred_timezone',
    'sms_opt_in',
    'sms_opted_out_at',
    'phone_verified_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'sms_opt_in' => 'boolean',
            'sms_opted_out_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isClient(): bool
    {
        return $this->role === UserRole::Client;
    }

    public function isBarber(): bool
    {
        return $this->role === UserRole::Barber;
    }

    public function isShopOwner(): bool
    {
        return $this->role === UserRole::ShopOwner;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->isAdmin(),
            'barber' => $this->role->canAccessBarberDashboard(),
            default => false,
        };
    }

    /**
     * @return HasOne<Shop, $this>
     */
    public function ownedShop(): HasOne
    {
        return $this->hasOne(Shop::class, 'owner_id');
    }

    /**
     * @return HasMany<Chair, $this>
     */
    public function assignedChairs(): HasMany
    {
        return $this->hasMany(Chair::class, 'barber_user_id');
    }

    /**
     * Anonymize PII while keeping the row for immutable booking/ledger references.
     */
    public function anonymizeAndSoftDelete(): void
    {
        DB::transaction(function (): void {
            $this->tokens()->delete();

            if (config('session.driver') === 'database') {
                DB::table((string) config('session.table', 'sessions'))
                    ->where('user_id', $this->id)
                    ->delete();
            }

            $anonymizedEmail = sprintf('deleted-%d-%s@deleted.invalid', $this->id, Str::random(12));

            $this->forceFill([
                'name' => 'Deleted User',
                'email' => $anonymizedEmail,
                'phone_e164' => null,
                'password' => Str::random(64),
                'sms_opt_in' => false,
                'sms_opted_out_at' => now(),
                'remember_token' => null,
                'phone_verified_at' => null,
            ])->save();

            $this->delete();
        });
    }
}
