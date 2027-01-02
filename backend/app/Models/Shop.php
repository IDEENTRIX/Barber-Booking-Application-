<?php

namespace App\Models;

use App\Enums\StripeOnboardingStatus;
use App\Enums\SubscriptionPlanType;
use Carbon\CarbonImmutable;
use Database\Factories\ShopFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Cashier\Billable;

/**
 * @property int $id
 * @property int $owner_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string $address_line1
 * @property string|null $address_line2
 * @property string $city
 * @property string|null $region
 * @property string $postal_code
 * @property string $country_code
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string $timezone
 * @property string $currency_code
 * @property string|null $stripe_account_id
 * @property StripeOnboardingStatus $stripe_onboarding_status
 * @property bool $charges_enabled
 * @property bool $payouts_enabled
 * @property int|null $free_cancellation_cutoff_minutes
 * @property int $buffer_minutes
 * @property int $min_notice_minutes
 * @property int $max_advance_days
 * @property int $no_show_grace_minutes
 * @property SubscriptionPlanType $subscription_plan_type
 * @property bool $is_published
 * @property string|null $stripe_id
 * @property string|null $pm_type
 * @property string|null $pm_last_four
 * @property Carbon|CarbonImmutable|null $trial_ends_at
 * @property Carbon|CarbonImmutable|null $created_at
 * @property Carbon|CarbonImmutable|null $updated_at
 * @property Carbon|CarbonImmutable|null $deleted_at
 */
#[Fillable([
    'name',
    'slug',
    'description',
    'address_line1',
    'address_line2',
    'city',
    'region',
    'postal_code',
    'country_code',
    'latitude',
    'longitude',
    'timezone',
    'currency_code',
    'free_cancellation_cutoff_minutes',
    'buffer_minutes',
    'min_notice_minutes',
    'max_advance_days',
    'no_show_grace_minutes',
    'is_published',
])]
class Shop extends Model
{
    /** @use HasFactory<ShopFactory> */
    use Billable, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stripe_onboarding_status' => StripeOnboardingStatus::class,
            'subscription_plan_type' => SubscriptionPlanType::class,
            'charges_enabled' => 'boolean',
            'payouts_enabled' => 'boolean',
            'is_published' => 'boolean',
            'free_cancellation_cutoff_minutes' => 'integer',
            'buffer_minutes' => 'integer',
            'min_notice_minutes' => 'integer',
            'max_advance_days' => 'integer',
            'no_show_grace_minutes' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Shop $shop): void {
            if (DB::getDriverName() !== 'pgsql') {
                return;
            }

            if ($shop->latitude !== null && $shop->longitude !== null) {
                DB::statement(
                    'UPDATE shops SET location = ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography WHERE id = ?',
                    [(float) $shop->longitude, (float) $shop->latitude, $shop->id],
                );
            } else {
                DB::statement('UPDATE shops SET location = NULL WHERE id = ?', [$shop->id]);
            }
        });
    }

    public function canAcceptOnlineBookings(): bool
    {
        if (! $this->is_published) {
            return false;
        }

        if (! config('barberflow.subscriptions.enforce_active', false)) {
            return true;
        }

        return $this->subscribed('default');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsToMany<Specialty, $this>
     */
    public function specialties(): BelongsToMany
    {
        return $this->belongsToMany(Specialty::class, 'shop_specialty');
    }

    /**
     * @return HasMany<Chair, $this>
     */
    public function chairs(): HasMany
    {
        return $this->hasMany(Chair::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<Service, $this>
     */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<ShopHour, $this>
     */
    public function hours(): HasMany
    {
        return $this->hasMany(ShopHour::class)->orderBy('day_of_week');
    }

    /**
     * @return HasMany<ScheduleException, $this>
     */
    public function scheduleExceptions(): HasMany
    {
        return $this->hasMany(ScheduleException::class)->orderBy('starts_at');
    }

    /**
     * @return HasMany<ShopPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(ShopPhoto::class)->orderByDesc('is_cover')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
