<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Shop;
use Carbon\CarbonImmutable;
use DateTimeZone;

class ShopAvailabilitySummaryService
{
    public function __construct(
        private readonly AvailabilityService $availability,
    ) {}

    /**
     * Computes live Discover summary fields (next open slot, booked density, min price & deposit).
     *
     * @return array{
     *     next_label: string|null,
     *     next_open_starts_at: string|null,
     *     button_label: string,
     *     booked_fraction: float,
     *     min_price_minor: int|null,
     *     min_deposit_minor: int|null
     * }
     */
    public function summarize(Shop $shop): array
    {
        $services = $shop->relationLoaded('services')
            ? $shop->services->where('is_active', true)->values()
            : $shop->services()->where('is_active', true)->get();

        /** @var Service|null $primaryService */
        $primaryService = $services->sortBy('price_minor')->first();
        $minPriceMinor = $primaryService?->price_minor;
        $minDepositMinor = $services->min('deposit_minor');

        $tz = new DateTimeZone($shop->timezone);
        $todayLocal = CarbonImmutable::now($tz);
        $dayStartUtc = $todayLocal->startOfDay()->utc();
        $dayEndUtc = $todayLocal->endOfDay()->utc();

        $activeBookingsToday = Booking::query()
            ->where('shop_id', $shop->id)
            ->whereIn('status', BookingStatus::activeValues())
            ->whereBetween('starts_at', [$dayStartUtc, $dayEndUtc])
            ->count();

        $chairsCount = max(1, (int) ($shop->chairs_count ?? $shop->chairs()->where('is_active', true)->count()));
        $estimatedCapacity = $chairsCount * 8;
        $bookedFraction = min(0.95, max(0.12, $activeBookingsToday / $estimatedCapacity));

        $nextLabel = null;
        $nextStartsAtUtc = null;
        $buttonLabel = 'See times';

        if ($primaryService !== null) {
            for ($offset = 0; $offset < 3; $offset++) {
                $targetDate = $todayLocal->addDays($offset)->format('Y-m-d');
                $slots = $this->availability->getSlots($shop, $primaryService, $targetDate);

                if ($slots !== []) {
                    $firstLocal = CarbonImmutable::parse($slots[0]['local_starts_at']);
                    $timeText = $firstLocal->format('g:i A');
                    $nextLabel = $offset === 0
                        ? $timeText
                        : ($offset === 1 ? "Tomorrow {$timeText}" : $firstLocal->format('D')." {$timeText}");
                    $nextStartsAtUtc = $slots[0]['starts_at'];
                    $buttonLabel = $offset === 0 ? "Book {$timeText}" : "Book {$firstLocal->format('D g:i A')}";
                    break;
                }
            }
        }

        return [
            'next_label' => $nextLabel,
            'next_open_starts_at' => $nextStartsAtUtc,
            'button_label' => $buttonLabel,
            'booked_fraction' => round($bookedFraction, 2),
            'min_price_minor' => $minPriceMinor !== null ? (int) $minPriceMinor : null,
            'min_deposit_minor' => $minDepositMinor !== null ? (int) $minDepositMinor : null,
        ];
    }
}
