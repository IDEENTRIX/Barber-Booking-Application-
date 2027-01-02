<?php

namespace App\Filament\Barber\Pages;

use App\Models\PlatformAuditLog;
use App\Models\Shop;
use App\Models\Specialty;
use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ShopSettingsPage extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Shop Settings';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.barber.pages.shop-settings-page';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->isShopOwner();
    }

    public function mount(): void
    {
        $shop = $this->findShop();

        if ($shop === null) {
            $this->getSchema('form')?->fill([
                'country_code' => (string) config('barberflow.country', 'US'),
                'currency_code' => (string) config('barberflow.currency', 'USD'),
                'timezone' => 'America/New_York',
                'free_cancellation_cutoff_hours' => null,
                'buffer_minutes' => 0,
                'min_notice_minutes' => 0,
                'max_advance_days' => 60,
                'no_show_grace_minutes' => 10,
                'is_published' => false,
                'specialty_ids' => [],
            ]);

            return;
        }

        $this->getSchema('form')?->fill([
            'name' => $shop->name,
            'description' => $shop->description,
            'address_line1' => $shop->address_line1,
            'city' => $shop->city,
            'region' => $shop->region,
            'postal_code' => $shop->postal_code,
            'country_code' => $shop->country_code,
            'currency_code' => $shop->currency_code,
            'timezone' => $shop->timezone,
            'free_cancellation_cutoff_hours' => $shop->free_cancellation_cutoff_minutes !== null
                ? round($shop->free_cancellation_cutoff_minutes / 60, 2)
                : null,
            'buffer_minutes' => $shop->buffer_minutes,
            'min_notice_minutes' => $shop->min_notice_minutes,
            'max_advance_days' => $shop->max_advance_days,
            'no_show_grace_minutes' => $shop->no_show_grace_minutes,
            'is_published' => $shop->is_published,
            'specialty_ids' => $shop->specialties()->pluck('specialties.id')->all(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required()->maxLength(150),
                Textarea::make('description')->maxLength(2000)->columnSpanFull(),
                TextInput::make('address_line1')->label('Address')->required()->maxLength(200),
                TextInput::make('city')->required()->maxLength(120),
                TextInput::make('region')->label('State / Region')->maxLength(120),
                TextInput::make('postal_code')->required()->maxLength(32),
                TextInput::make('country_code')->label('Country (ISO 2-letter)')->required()->length(2),
                TextInput::make('currency_code')->label('Currency (ISO 4217)')->required()->length(3),
                TextInput::make('timezone')->label('IANA Time Zone')->required()->maxLength(64),
                TextInput::make('free_cancellation_cutoff_hours')
                    ->label('Free Cancellation & Reschedule Cut-Off (hours before appointment)')
                    ->helperText('Leave blank for free cancellation anytime. Enter 0 to always keep client deposits on cancellation.')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(168)
                    ->nullable(),
                TextInput::make('buffer_minutes')
                    ->label('Clean-Up Buffer After Service (minutes)')
                    ->helperText('Blocks extra time on the chair after each cut. Clients only see the service duration.')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(120)
                    ->default(0)
                    ->required(),
                TextInput::make('min_notice_minutes')
                    ->label('Minimum Booking Notice (minutes)')
                    ->helperText('Prevents last-minute online bookings inside this window. Enter 0 for no minimum.')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(10080)
                    ->default(0)
                    ->required(),
                TextInput::make('max_advance_days')
                    ->label('Advance Booking Window (days)')
                    ->helperText('How far in the future clients can book online.')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(365)
                    ->default(60)
                    ->required(),
                TextInput::make('no_show_grace_minutes')
                    ->label('No-Show Grace Period (minutes)')
                    ->helperText('Barbers can mark a booking no-show only after this many minutes past start time.')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(120)
                    ->default(10)
                    ->required(),
                Select::make('specialty_ids')
                    ->label('Specialties')
                    ->multiple()
                    ->options(fn (): array => Specialty::query()->orderBy('sort_order')->pluck('name', 'id')->all()),
                Toggle::make('is_published')->label('Published (visible in search)'),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        /** @var User $user */
        $user = Auth::user();
        $shop = $this->findShop();

        /** @var array<string, mixed> $state */
        $state = $this->getSchema('form')?->getState() ?? [];

        $specialtyIds = is_array($state['specialty_ids'] ?? null) ? $state['specialty_ids'] : [];
        unset($state['specialty_ids']);

        $cutoffHours = $state['free_cancellation_cutoff_hours'] ?? null;
        unset($state['free_cancellation_cutoff_hours']);
        $state['free_cancellation_cutoff_minutes'] = ($cutoffHours === null || $cutoffHours === '')
            ? null
            : (int) round(((float) $cutoffHours) * 60);

        $state['country_code'] = strtoupper((string) ($state['country_code'] ?? 'US'));
        $state['currency_code'] = strtoupper((string) ($state['currency_code'] ?? 'USD'));

        if ($shop === null) {
            $state['slug'] = $this->generateUniqueSlug((string) $state['name']);
            $shop = new Shop($state);
            $shop->owner_id = $user->id;
            $shop->save();
            $message = 'Shop created';
        } else {
            $watchedPolicyFields = [
                'free_cancellation_cutoff_minutes',
                'buffer_minutes',
                'min_notice_minutes',
                'max_advance_days',
                'no_show_grace_minutes',
            ];
            $before = $shop->only($watchedPolicyFields);
            $shop->fill($state);
            $shop->save();
            $after = $shop->only($watchedPolicyFields);

            if ($before !== $after) {
                PlatformAuditLog::query()->create([
                    'admin_user_id' => $user->id,
                    'action' => 'shop_policy_updated',
                    'subject_type' => Shop::class,
                    'subject_id' => $shop->id,
                    'metadata' => [
                        'actor_role' => $user->role->value,
                        'before' => $before,
                        'after' => $after,
                    ],
                    'created_at' => now('UTC')->toImmutable(),
                ]);
            }

            $message = 'Shop settings saved';
        }

        $shop->specialties()->sync($specialtyIds);

        Notification::make()
            ->title($message)
            ->success()
            ->send();
    }

    private function findShop(): ?Shop
    {
        /** @var User $user */
        $user = Auth::user();

        return $user->ownedShop()->first();
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $base = $base !== '' ? $base : 'barbershop';
        $slug = $base;
        $suffix = 2;

        while (Shop::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
