<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\LedgerDirection;
use App\Models\DepositLedgerEntry;
use App\Support\MoneyFormatter;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentLedgerWidget extends TableWidget
{
    protected static ?string $heading = 'Recent Deposit Ledger Activity';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(DepositLedgerEntry::query()->with(['shop', 'booking'])->latest('created_at')->limit(8))
            ->columns([
                TextColumn::make('created_at')->label('Timestamp')->dateTime('M j, g:i A')->sortable(),
                TextColumn::make('shop.name')->label('Shop'),
                TextColumn::make('booking.booking_ref')->label('Booking'),
                TextColumn::make('entry_type')
                    ->label('Event')
                    ->badge()
                    ->color('warning'),
                TextColumn::make('direction')
                    ->badge()
                    ->color(fn (LedgerDirection $state): string => match ($state) {
                        LedgerDirection::Credit => 'success',
                        LedgerDirection::Debit => 'danger',
                        LedgerDirection::Info => 'gray',
                    }),
                TextColumn::make('amount_minor')
                    ->label('Amount')
                    ->formatStateUsing(fn (DepositLedgerEntry $record): string => MoneyFormatter::format($record->amount_minor, $record->currency_code)),
                TextColumn::make('notes')->limit(40),
            ])
            ->paginated(false);
    }
}
