<?php

namespace App\Filament\Admin\Resources;

use App\Actions\RemoveShopAction;
use App\Enums\StripeOnboardingStatus;
use App\Filament\Admin\Resources\ShopResource\Pages;
use App\Models\Shop;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ShopResource extends Resource
{
    protected static ?string $model = Shop::class;

    protected static string|UnitEnum|null $navigationGroup = 'Platform';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        return (string) Shop::query()->count();
    }

    /**
     * @return Builder<Shop>
     */
    public static function getEloquentQuery(): Builder
    {
        return Shop::query()->with(['owner'])->withCount(['chairs', 'services', 'bookings']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('bold'),
                TextColumn::make('city')->searchable()->sortable()->badge()->color('gray'),
                TextColumn::make('owner.email')->label('Owner')->searchable(),
                TextColumn::make('chairs_count')->label('Chairs')->sortable(),
                TextColumn::make('services_count')->label('Services')->sortable(),
                TextColumn::make('subscription_plan_type')
                    ->label('Plan')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => ucwords(str_replace('_', ' ', (string) $state->value)))
                    ->color('info'),
                TextColumn::make('stripe_onboarding_status')
                    ->label('Stripe Connect')
                    ->badge()
                    ->color(fn (StripeOnboardingStatus $state): string => match ($state) {
                        StripeOnboardingStatus::Complete => 'success',
                        StripeOnboardingStatus::Pending => 'warning',
                        StripeOnboardingStatus::Restricted => 'danger',
                        StripeOnboardingStatus::NotStarted => 'gray',
                    }),
                IconColumn::make('is_published')->label('Live')->boolean(),
            ])
            ->recordActions([
                Action::make('remove_shop')
                    ->label('Remove Shop')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->requiresConfirmation()
                    ->modalHeading(fn (Shop $record): string => "Remove {$record->name}")
                    ->modalDescription(function (Shop $record): string {
                        $future = app(RemoveShopAction::class)->getFutureActiveBookings($record);
                        $count = $future->count();

                        if ($count === 0) {
                            return 'No future active bookings found. The shop will be unpublished and soft-deleted.';
                        }

                        $refs = $future->take(10)->pluck('booking_ref')->implode(', ');
                        $more = $count > 10 ? ' (and '.($count - 10).' more)' : '';

                        return "This shop has {$count} future active booking(s): {$refs}{$more}. Confirming will cancel all of them, queue full deposit refunds, and soft-delete the shop.";
                    })
                    ->schema([
                        TextInput::make('reason')->label('Removal reason')->maxLength(255),
                    ])
                    ->action(function (Shop $record, array $data): void {
                        /** @var User $admin */
                        $admin = Auth::user();
                        $reason = isset($data['reason']) ? (string) $data['reason'] : null;

                        $result = app(RemoveShopAction::class)->execute($record, $admin, $reason);

                        Notification::make()
                            ->title('Shop removed safely')
                            ->body("Cancelled {$result['cancelled_count']} future booking(s) and queued {$result['refunded_count']} refund(s).")
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShops::route('/'),
        ];
    }
}
