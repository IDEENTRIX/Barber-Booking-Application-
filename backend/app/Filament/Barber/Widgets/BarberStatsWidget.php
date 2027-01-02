<?php

namespace App\Filament\Barber\Widgets;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Models\Booking;
use App\Models\User;
use App\Support\MoneyFormatter;
use DateTimeZone;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class BarberStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user === null) {
            return [];
        }

        $query = Booking::query();
        $currency = (string) config('barberflow.currency', 'USD');
        $timezone = 'UTC';

        if ($user->isShopOwner()) {
            $shop = $user->ownedShop()->first();
            if ($shop === null) {
                return [Stat::make('Shop Setup', 'Create your shop to view stats')];
            }
            $query->where('shop_id', $shop->id);
            $currency = $shop->currency_code;
            $timezone = $shop->timezone;
        } else {
            $chairs = $user->assignedChairs()->with('shop')->get();
            $chairIds = $chairs->pluck('id');
            $query->whereIn('chair_id', $chairIds);
            $firstChair = $chairs->first();
            if ($firstChair !== null) {
                $currency = $firstChair->shop->currency_code;
                $timezone = $firstChair->shop->timezone;
            }
        }

        $tz = new DateTimeZone($timezone);
        $todayStartUtc = Carbon::now($tz)->startOfDay()->utc();
        $todayEndUtc = Carbon::now($tz)->endOfDay()->utc();

        $todayCount = (clone $query)
            ->whereIn('status', BookingStatus::activeValues())
            ->whereBetween('starts_at', [$todayStartUtc, $todayEndUtc])
            ->count();

        $upcomingCount = (clone $query)
            ->whereIn('status', [BookingStatus::Booked->value, BookingStatus::Confirmed->value])
            ->where('starts_at', '>', now('UTC'))
            ->count();

        $completedRevenue = (int) (clone $query)
            ->where('status', BookingStatus::Completed->value)
            ->sum('price_minor_snapshot');

        $depositsHeld = (int) (clone $query)
            ->where('deposit_status', DepositStatus::Paid->value)
            ->sum('deposit_minor_snapshot');

        $depositsKept = (int) (clone $query)
            ->where('deposit_status', DepositStatus::Kept->value)
            ->sum('deposit_minor_snapshot');

        return [
            Stat::make("Today's Bookings", (string) $todayCount)
                ->description('Active chairs scheduled today')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color('primary')
                ->chart([1, 2, 1, 3, 2, 4, max(1, $todayCount)]),
            Stat::make('Upcoming', (string) $upcomingCount)
                ->description('Confirmed & booked ahead')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color('info'),
            Stat::make('Completed Revenue', MoneyFormatter::format($completedRevenue, $currency))
                ->description('Total earned from completed cuts')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success')
                ->chart([40, 85, 110, 145, 170, 210, max(1, (int) round($completedRevenue / 100))]),
            Stat::make('Deposits Held', MoneyFormatter::format($depositsHeld, $currency))
                ->description('Awaiting appointment outcome')
                ->descriptionIcon(Heroicon::OutlinedLockClosed)
                ->color('warning'),
            Stat::make('Deposits Kept', MoneyFormatter::format($depositsKept, $currency))
                ->description('No-show protection payout')
                ->descriptionIcon(Heroicon::OutlinedShieldCheck)
                ->color('gray'),
        ];
    }
}
