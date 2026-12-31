<?php

namespace App\Filament\Admin\Resources;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Filament\Admin\Resources\BookingResource\Pages;
use App\Models\Booking;
use App\Support\MoneyFormatter;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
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
        return Booking::query()->with(['shop', 'chair']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking_ref')->label('Ref')->searchable()->copyable(),
                TextColumn::make('shop.name')->label('Shop')->searchable()->sortable(),
                TextColumn::make('client_name_snapshot')->label('Client')->searchable(),
                TextColumn::make('service_name_snapshot')->label('Service'),
                TextColumn::make('starts_at')->dateTime('M j, Y g:i A')->sortable(),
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
                SelectFilter::make('status')
                    ->options(collect(BookingStatus::cases())->mapWithKeys(fn (BookingStatus $s): array => [$s->value => ucwords(str_replace('_', ' ', $s->value))])->all()),
                SelectFilter::make('deposit_status')
                    ->options(collect(DepositStatus::cases())->mapWithKeys(fn (DepositStatus $s): array => [$s->value => ucwords(str_replace('_', ' ', $s->value))])->all()),
                SelectFilter::make('shop_id')->label('Shop')->relationship('shop', 'name'),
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
