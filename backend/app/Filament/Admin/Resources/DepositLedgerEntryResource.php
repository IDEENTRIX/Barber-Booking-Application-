<?php

namespace App\Filament\Admin\Resources;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Filament\Admin\Resources\DepositLedgerEntryResource\Pages;
use App\Models\DepositLedgerEntry;
use App\Support\MoneyFormatter;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class DepositLedgerEntryResource extends Resource
{
    protected static ?string $model = DepositLedgerEntry::class;

    protected static ?string $navigationLabel = 'Deposit Ledger';

    protected static string|UnitEnum|null $navigationGroup = 'Finance & Audit';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        return (string) DepositLedgerEntry::query()->count();
    }

    /**
     * @return Builder<DepositLedgerEntry>
     */
    public static function getEloquentQuery(): Builder
    {
        return DepositLedgerEntry::query()->with(['booking', 'shop']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Recorded')->dateTime('M j, Y H:i')->sortable(),
                TextColumn::make('shop.name')->label('Shop')->searchable()->sortable(),
                TextColumn::make('booking.booking_ref')->label('Booking')->searchable()->copyable(),
                TextColumn::make('entry_type')
                    ->label('Event Type')
                    ->badge()
                    ->formatStateUsing(fn (LedgerEntryType $state): string => ucwords(str_replace('_', ' ', $state->value)))
                    ->color(fn (LedgerEntryType $state): string => match ($state) {
                        LedgerEntryType::ChargeSucceeded, LedgerEntryType::DisputeWon => 'success',
                        LedgerEntryType::ChargeFailed, LedgerEntryType::RefundFailed, LedgerEntryType::TransferFailed, LedgerEntryType::DisputeLost => 'danger',
                        LedgerEntryType::DisputeOpened, LedgerEntryType::RefundInitiated, LedgerEntryType::RefundSucceeded => 'warning',
                        default => 'info',
                    }),
                TextColumn::make('direction')
                    ->badge()
                    ->color(fn (LedgerDirection $state): string => match ($state) {
                        LedgerDirection::Credit => 'success',
                        LedgerDirection::Debit => 'danger',
                        LedgerDirection::Info => 'gray',
                    }),
                TextColumn::make('amount_minor')
                    ->label('Amount')
                    ->formatStateUsing(fn (DepositLedgerEntry $record): string => MoneyFormatter::format($record->amount_minor, $record->currency_code))
                    ->sortable(),
                TextColumn::make('actor_type')->label('Actor')->badge()->color('gray'),
                TextColumn::make('notes')->searchable()->limit(42)->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('direction')
                    ->options(collect(LedgerDirection::cases())->mapWithKeys(fn (LedgerDirection $d): array => [$d->value => ucfirst($d->value)])->all()),
                SelectFilter::make('entry_type')
                    ->label('Event Type')
                    ->options(collect(LedgerEntryType::cases())->mapWithKeys(fn (LedgerEntryType $t): array => [$t->value => ucwords(str_replace('_', ' ', $t->value))])->all()),
                SelectFilter::make('shop_id')
                    ->label('Shop')
                    ->relationship('shop', 'name'),
            ])
            ->emptyStateHeading('No deposit ledger entries yet')
            ->emptyStateDescription('Ledger records are append-only and automatically created when deposits are captured, applied, kept, refunded, or disputed.')
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDepositLedgerEntries::route('/'),
        ];
    }
}
