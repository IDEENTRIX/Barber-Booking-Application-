<?php

namespace App\Filament\Barber\Widgets;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use DateTimeZone;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class TodaysChairsWidget extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = "Today's Chairs";

    public function table(Table $table): Table
    {
        /** @var User|null $user */
        $user = Auth::user();

        $query = Booking::query()->with(['chair']);

        if ($user === null) {
            $query->whereRaw('1 = 0');
        } elseif ($user->isShopOwner()) {
            $shop = $user->ownedShop()->first();
            if ($shop === null) {
                $query->whereRaw('1 = 0');
            } else {
                $tz = new DateTimeZone($shop->timezone);
                $query->where('shop_id', $shop->id)
                    ->whereIn('status', BookingStatus::activeValues())
                    ->whereBetween('starts_at', [
                        Carbon::now($tz)->startOfDay()->utc(),
                        Carbon::now($tz)->endOfDay()->utc(),
                    ]);
            }
        } else {
            $chairs = $user->assignedChairs()->with('shop')->get();
            $chairIds = $chairs->pluck('id');
            $firstChair = $chairs->first();
            $timezone = $firstChair !== null ? $firstChair->shop->timezone : 'UTC';
            $tz = new DateTimeZone($timezone);
            $query->whereIn('chair_id', $chairIds)
                ->whereIn('status', BookingStatus::activeValues())
                ->whereBetween('starts_at', [
                    Carbon::now($tz)->startOfDay()->utc(),
                    Carbon::now($tz)->endOfDay()->utc(),
                ]);
        }

        return $table
            ->query($query->orderBy('chair_id')->orderBy('starts_at'))
            ->columns([
                TextColumn::make('chair.display_name')->label('Chair'),
                TextColumn::make('source')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (string $state): string => $state === 'manual' ? 'warning' : 'gray'),
                TextColumn::make('starts_at')
                    ->label('Time')
                    ->formatStateUsing(fn (Booking $record): string => $record->starts_at
                        ->setTimezone(new DateTimeZone($record->shop_timezone_snapshot))
                        ->format('g:i A'))
                    ->description(fn (Booking $record): ?string => $record->buffer_minutes_snapshot > 0
                        ? 'Blocked until '.$record->blocked_ends_at->setTimezone(new DateTimeZone($record->shop_timezone_snapshot))->format('g:i A')
                        : null),
                TextColumn::make('service_name_snapshot')->label('Service'),
                TextColumn::make('client_name_snapshot')->label('Client'),
                TextColumn::make('status')->badge(),
            ])
            ->paginated(false);
    }
}
