<?php

namespace App\Filament\Admin\Resources;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\TransferStatus;
use App\Exceptions\InvalidBookingTransitionException;
use App\Exceptions\SlotUnavailableException;
use App\Filament\Admin\Resources\BookingResource\Pages;
use App\Models\Booking;
use App\Models\PlatformAuditLog;
use App\Models\StripeTransfer;
use App\Models\User;
use App\Services\BookingNotificationService;
use App\Services\BookingService;
use App\Services\DepositService;
use App\Support\MoneyFormatter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static string|UnitEnum|null $navigationGroup = 'Platform';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        return (string) Booking::query()->count();
    }

    /**
     * @return Builder<Booking>
     */
    public static function getEloquentQuery(): Builder
    {
        return Booking::query()->with(['shop', 'chair', 'transfers']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking_ref')->label('Ref')->searchable()->copyable(),
                TextColumn::make('source')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (string $state): string => $state === 'manual' ? 'warning' : 'gray'),
                TextColumn::make('shop.name')->label('Shop')->searchable()->sortable(),
                TextColumn::make('client_name_snapshot')->label('Client')->searchable(),
                TextColumn::make('service_name_snapshot')->label('Service'),
                TextColumn::make('starts_at')->dateTime('M j, Y g:i A')->sortable(),
                TextColumn::make('no_show_transfer_due_at')->label('Transfer Hold Until')->dateTime('M j, g:i A')->placeholder('—'),
                TextColumn::make('price_minor_snapshot')
                    ->label('Price')
                    ->formatStateUsing(fn (Booking $record): string => MoneyFormatter::format($record->price_minor_snapshot, $record->currency_code)),
                TextColumn::make('deposit_minor_snapshot')
                    ->label('Deposit')
                    ->formatStateUsing(fn (Booking $record): string => MoneyFormatter::format($record->deposit_minor_snapshot, $record->currency_code)),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (BookingStatus $state): string => match ($state) {
                        BookingStatus::Completed, BookingStatus::Confirmed => 'success',
                        BookingStatus::Booked => 'info',
                        BookingStatus::PendingPayment => 'warning',
                        BookingStatus::Cancelled, BookingStatus::Expired => 'danger',
                        BookingStatus::NoShow => 'gray',
                    }),
                TextColumn::make('deposit_status')
                    ->label('Deposit Status')
                    ->badge()
                    ->color(fn (DepositStatus $state): string => match ($state) {
                        DepositStatus::Applied, DepositStatus::Paid => 'success',
                        DepositStatus::Kept, DepositStatus::RefundPending => 'warning',
                        DepositStatus::RefundFailed, DepositStatus::Disputed => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Filter::make('no_show_review')
                    ->label('No-Show Review (Pending 24h Hold)')
                    ->query(fn (Builder $query): Builder => $query
                        ->where('status', BookingStatus::NoShow->value)
                        ->whereNotNull('no_show_transfer_due_at')),
                SelectFilter::make('source')
                    ->options(['online' => 'Online', 'manual' => 'Manual']),
                SelectFilter::make('status')
                    ->options(collect(BookingStatus::cases())->mapWithKeys(fn (BookingStatus $s): array => [$s->value => ucwords(str_replace('_', ' ', $s->value))])->all()),
                SelectFilter::make('deposit_status')
                    ->options(collect(DepositStatus::cases())->mapWithKeys(fn (DepositStatus $s): array => [$s->value => ucwords(str_replace('_', ' ', $s->value))])->all()),
                SelectFilter::make('shop_id')->label('Shop')->relationship('shop', 'name'),
            ])
            ->recordActions([
                Action::make('undo_no_show')
                    ->label('Undo No-Show')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(function (Booking $record): bool {
                        if ($record->status !== BookingStatus::NoShow) {
                            return false;
                        }

                        return ! $record->transfers->contains(fn (StripeTransfer $t): bool => $t->reason === 'no_show' && in_array($t->status, [TransferStatus::Succeeded, TransferStatus::Reversed], true));
                    })
                    ->schema([
                        TextInput::make('reason')->label('Review reason')->maxLength(255),
                    ])
                    ->action(function (Booking $record, array $data): void {
                        /** @var User $admin */
                        $admin = Auth::user();
                        $reason = isset($data['reason']) ? (string) $data['reason'] : 'Reversed during admin no-show review';

                        try {
                            $updated = app(BookingService::class)->undoNoShow($record, $admin, $reason);
                        } catch (InvalidBookingTransitionException|SlotUnavailableException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();

                            return;
                        }

                        app(DepositService::class)->recordNoShowReversedLedger($updated, $admin->id, $admin->role->value, $reason);
                        app(BookingNotificationService::class)->scheduleNoShowReversed($updated);

                        PlatformAuditLog::query()->create([
                            'admin_user_id' => $admin->id,
                            'action' => 'no_show_reversed_by_admin',
                            'subject_type' => Booking::class,
                            'subject_id' => $updated->id,
                            'metadata' => [
                                'booking_ref' => $updated->booking_ref,
                                'restored_status' => $updated->status->value,
                                'reason' => $reason,
                            ],
                            'created_at' => now('UTC')->toImmutable(),
                        ]);

                        Notification::make()->title('No-show reversed and pending transfer cancelled')->success()->send();
                    }),
            ])
            ->defaultSort('starts_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookings::route('/'),
        ];
    }
}
