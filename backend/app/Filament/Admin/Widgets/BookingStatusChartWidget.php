<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Filament\Widgets\ChartWidget;

class BookingStatusChartWidget extends ChartWidget
{
    protected ?string $heading = 'Bookings by Status';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 1;

    protected function getData(): array
    {
        $statuses = [
            BookingStatus::Completed,
            BookingStatus::Confirmed,
            BookingStatus::Booked,
            BookingStatus::PendingPayment,
            BookingStatus::NoShow,
            BookingStatus::Cancelled,
        ];

        $labels = [];
        $values = [];

        foreach ($statuses as $status) {
            $labels[] = ucwords(str_replace('_', ' ', $status->value));
            $values[] = Booking::query()->where('status', $status->value)->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Bookings',
                    'data' => $values,
                    'backgroundColor' => ['#10b981', '#3b82f6', '#d4af6a', '#f59e0b', '#6b7280', '#ef4444'],
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
