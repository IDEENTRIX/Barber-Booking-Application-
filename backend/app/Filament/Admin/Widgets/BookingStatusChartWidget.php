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
                    'backgroundColor' => ['#14212b', '#0b5fa5', '#6aa9d9', '#cfe6dc', '#7a1f2b', '#465661'],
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
