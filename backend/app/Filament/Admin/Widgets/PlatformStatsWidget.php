<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Models\Booking;
use App\Models\Shop;
use App\Support\MoneyFormatter;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlatformStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $currency = (string) config('barberflow.currency', 'USD');

        $shopCount = Shop::query()->count();
        $publishedCount = Shop::query()->where('is_published', true)->count();
        $bookingCount = Booking::query()->count();
        $completedRevenue = (int) Booking::query()
            ->where('status', BookingStatus::Completed->value)
            ->sum('price_minor_snapshot');
        $depositsHeld = (int) Booking::query()
            ->where('deposit_status', DepositStatus::Paid->value)
            ->sum('deposit_minor_snapshot');
        $depositsKept = (int) Booking::query()
            ->where('deposit_status', DepositStatus::Kept->value)
            ->sum('deposit_minor_snapshot');
        $depositsRefunded = (int) Booking::query()
            ->where('deposit_status', DepositStatus::Refunded->value)
            ->sum('deposit_minor_snapshot');

        return [
            Stat::make('Active Shops', (string) $shopCount)
                ->description("{$publishedCount} published live")
                ->descriptionIcon(Heroicon::OutlinedBuildingStorefront)
                ->color('primary')
                ->chart([1, 1, 2, 2, 2, 3, $shopCount]),
            Stat::make('Total Bookings', (string) $bookingCount)
                ->description('All-time across platform')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color('info')
                ->chart([2, 4, 3, 6, 5, 8, $bookingCount]),
            Stat::make('Completed Revenue', MoneyFormatter::format($completedRevenue, $currency))
                ->description('Gross service value completed')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success')
                ->chart([45, 90, 140, 185, 220, 275, max(1, (int) round($completedRevenue / 100))]),
            Stat::make('Deposits Held', MoneyFormatter::format($depositsHeld, $currency))
                ->description('Currently held on platform')
                ->descriptionIcon(Heroicon::OutlinedLockClosed)
                ->color('warning'),
            Stat::make('Deposits Kept (No-Show)', MoneyFormatter::format($depositsKept, $currency))
                ->description('Transferred to barbers')
                ->descriptionIcon(Heroicon::OutlinedShieldCheck)
                ->color('gray'),
            Stat::make('Deposits Refunded', MoneyFormatter::format($depositsRefunded, $currency))
                ->description('Returned on cancellation')
                ->descriptionIcon(Heroicon::OutlinedArrowUturnLeft)
                ->color('danger'),
        ];
    }
}
