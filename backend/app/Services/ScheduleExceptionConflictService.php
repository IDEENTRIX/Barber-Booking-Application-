<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Shop;
use Carbon\CarbonImmutable;
use DateTimeZone;
use Illuminate\Database\Eloquent\Collection;

class ScheduleExceptionConflictService
{
    /**
     * Finds active bookings that overlap a proposed or saved time-off window.
     * Never cancels or modifies any booking.
     *
     * @return Collection<int, Booking>
     */
    public function findConflicts(
        Shop $shop,
        CarbonImmutable $startsAtUtc,
        CarbonImmutable $endsAtUtc,
        ?int $chairId = null,
    ): Collection {
        return Booking::query()
            ->with(['chair'])
            ->where('shop_id', $shop->id)
            ->when($chairId !== null, fn ($query) => $query->where('chair_id', $chairId))
            ->whereIn('status', BookingStatus::activeValues())
            ->where('starts_at', '<', $endsAtUtc->utc())
            ->where('blocked_ends_at', '>', $startsAtUtc->utc())
            ->orderBy('starts_at')
            ->get();
    }

    /**
     * Formats overlapping bookings as an API-friendly warning payload.
     *
     * @return array{
     *     conflicting_bookings_count: int,
     *     conflicting_bookings: list<array<string, mixed>>
     * }
     */
    public function buildWarningPayload(
        Shop $shop,
        CarbonImmutable $startsAtUtc,
        CarbonImmutable $endsAtUtc,
        ?int $chairId = null,
    ): array {
        $conflicts = $this->findConflicts($shop, $startsAtUtc, $endsAtUtc, $chairId);

        $items = [];
        foreach ($conflicts as $booking) {
            $tz = new DateTimeZone($booking->shop_timezone_snapshot);
            $items[] = [
                'booking_ref' => $booking->booking_ref,
                'chair_id' => $booking->chair_id,
                'chair_name' => $booking->chair->display_name,
                'client_name' => $booking->client_name_snapshot,
                'service_name' => $booking->service_name_snapshot,
                'status' => $booking->status->value,
                'starts_at' => $booking->starts_at->utc()->toIso8601ZuluString(),
                'ends_at' => $booking->ends_at->utc()->toIso8601ZuluString(),
                'local_starts_at' => $booking->starts_at->setTimezone($tz)->toIso8601String(),
                'local_ends_at' => $booking->ends_at->setTimezone($tz)->toIso8601String(),
                'shop_timezone' => $booking->shop_timezone_snapshot,
            ];
        }

        return [
            'conflicting_bookings_count' => count($items),
            'conflicting_bookings' => $items,
        ];
    }
}
