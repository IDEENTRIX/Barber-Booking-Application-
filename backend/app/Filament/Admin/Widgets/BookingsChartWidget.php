<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Booking;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class BookingsChartWidget extends ChartWidget
{
    protected ?string $heading = 'Bookings — Last 10 Days';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 1;

    protected function getData(): array
    {
        $labels = [];
        $counts = [];

        for ($i = 9; $i >= 0; $i--) {
            $day = Carbon::now('UTC')->subDays($i);
            $labels[] = $day->format('M j');
            $counts[] = Booking::query()
                ->whereBetween('starts_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
                ->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Bookings',
                    'data' => $counts,
                    'borderColor' => '#d4af6a',
                    'backgroundColor' => 'rgba(212, 175, 106, 0.2)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
