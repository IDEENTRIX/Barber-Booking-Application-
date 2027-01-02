<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\ScheduleException;
use App\Models\Service;
use App\Models\Shop;
use App\Models\ShopHour;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /**
     * Returns open slots for a given shop-local date (YYYY-MM-DD), handling DST cleanly.
     *
     * @return list<array{
     *     chair_id: int,
     *     chair_name: string,
     *     starts_at: string,
     *     ends_at: string,
     *     local_starts_at: string,
     *     local_ends_at: string
     * }>
     */
    public function getSlots(Shop $shop, Service $service, string $localDate, ?Chair $onlyChair = null): array
    {
        $tz = new DateTimeZone($shop->timezone);
        $utcTz = new DateTimeZone('UTC');

        $window = $this->resolveShopDayWindowUtc($shop, $localDate, $tz, $utcTz);

        if ($window === null) {
            return [];
        }

        [$windowStartUtc, $windowEndUtc] = $window;
        $durationMinutes = $service->duration_minutes;
        $bufferMinutes = max(0, (int) $shop->buffer_minutes);
        $blockedMinutes = $durationMinutes + $bufferMinutes;
        $stepMinutes = max(5, (int) config('barberflow.slot_step_minutes', 15));

        $chairs = $onlyChair !== null
            ? collect([$onlyChair])->filter(fn (Chair $c): bool => $c->shop_id === $shop->id && $c->is_active)
            : $shop->chairs()->where('is_active', true)->get();

        if ($chairs->isEmpty()) {
            return [];
        }

        $chairIds = $chairs->pluck('id')->all();

        $exceptions = ScheduleException::query()
            ->where('shop_id', $shop->id)
            ->where('is_closed', true)
            ->where(function ($query) use ($chairIds): void {
                $query->whereNull('chair_id')->orWhereIn('chair_id', $chairIds);
            })
            ->where('starts_at', '<', $windowEndUtc)
            ->where('ends_at', '>', $windowStartUtc)
            ->get();

        $activeBookings = Booking::query()
            ->where('shop_id', $shop->id)
            ->whereIn('chair_id', $chairIds)
            ->whereIn('status', BookingStatus::activeValues())
            ->where('starts_at', '<', $windowEndUtc)
            ->where('blocked_ends_at', '>', $windowStartUtc)
            ->get();

        $nowUtc = CarbonImmutable::now('UTC');
        $minStartUtc = $nowUtc->addMinutes(max(0, (int) $shop->min_notice_minutes));
        $maxAdvanceDays = max(1, (int) ($shop->max_advance_days ?: config('barberflow.max_advance_days', 60)));
        $maxStartUtc = $nowUtc->addDays($maxAdvanceDays);
        $slots = [];

        foreach ($chairs as $chair) {
            $cursor = $windowStartUtc;

            while ($cursor->addMinutes($blockedMinutes)->lte($windowEndUtc)) {
                $slotEnd = $cursor->addMinutes($durationMinutes);
                $blockedEnd = $cursor->addMinutes($blockedMinutes);

                if (
                    $cursor->gte($minStartUtc)
                    && $cursor->lte($maxStartUtc)
                    && ! $this->overlapsExceptions($exceptions, $chair->id, $cursor, $blockedEnd)
                    && ! $this->overlapsBookings($activeBookings, $chair->id, $cursor, $blockedEnd)
                ) {
                    $slots[] = [
                        'chair_id' => $chair->id,
                        'chair_name' => $chair->display_name,
                        'starts_at' => $cursor->toIso8601ZuluString(),
                        'ends_at' => $slotEnd->toIso8601ZuluString(),
                        'local_starts_at' => $cursor->setTimezone($tz)->toIso8601String(),
                        'local_ends_at' => $slotEnd->setTimezone($tz)->toIso8601String(),
                    ];
                }

                $cursor = $cursor->addMinutes($stepMinutes);
            }
        }

        return $slots;
    }

    /**
     * Checks whether a UTC slot fits cleanly within the shop's local hours and has no closed exception.
     */
    public function isSlotWithinSchedule(Shop $shop, Chair $chair, CarbonImmutable $startsAtUtc, CarbonImmutable $endsAtUtc): bool
    {
        $tz = new DateTimeZone($shop->timezone);
        $utcTz = new DateTimeZone('UTC');
        $localDate = $startsAtUtc->setTimezone($tz)->format('Y-m-d');

        $window = $this->resolveShopDayWindowUtc($shop, $localDate, $tz, $utcTz);

        if ($window === null) {
            return false;
        }

        [$windowStartUtc, $windowEndUtc] = $window;

        if ($startsAtUtc->lt($windowStartUtc) || $endsAtUtc->gt($windowEndUtc)) {
            return false;
        }

        $hasException = ScheduleException::query()
            ->where('shop_id', $shop->id)
            ->where('is_closed', true)
            ->where(function ($query) use ($chair): void {
                $query->whereNull('chair_id')->orWhere('chair_id', $chair->id);
            })
            ->where('starts_at', '<', $endsAtUtc)
            ->where('ends_at', '>', $startsAtUtc)
            ->exists();

        return ! $hasException;
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    private function resolveShopDayWindowUtc(Shop $shop, string $localDate, DateTimeZone $tz, DateTimeZone $utcTz): ?array
    {
        $dayAnchor = new DateTimeImmutable("{$localDate} 12:00:00", $tz);
        $dayOfWeek = (int) $dayAnchor->format('w'); // 0=Sunday .. 6=Saturday

        /** @var ShopHour|null $hours */
        $hours = $shop->hours()->where('day_of_week', $dayOfWeek)->first();

        if ($hours === null || $hours->is_closed || $hours->open_time === null || $hours->close_time === null) {
            return null;
        }

        $openStr = substr($hours->open_time, 0, 5);
        $closeStr = substr($hours->close_time, 0, 5);

        $localOpen = new DateTimeImmutable("{$localDate} {$openStr}:00", $tz);
        $localClose = new DateTimeImmutable("{$localDate} {$closeStr}:00", $tz);

        $utcOpen = CarbonImmutable::instance($localOpen->setTimezone($utcTz));
        $utcClose = CarbonImmutable::instance($localClose->setTimezone($utcTz));

        if ($utcClose->lte($utcOpen)) {
            return null;
        }

        return [$utcOpen, $utcClose];
    }

    /**
     * @param  Collection<int, ScheduleException>  $exceptions
     */
    private function overlapsExceptions(Collection $exceptions, int $chairId, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        foreach ($exceptions as $exception) {
            if ($exception->chair_id !== null && $exception->chair_id !== $chairId) {
                continue;
            }

            if ($exception->starts_at->lt($end) && $exception->ends_at->gt($start)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     */
    private function overlapsBookings(Collection $bookings, int $chairId, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        foreach ($bookings as $booking) {
            if ($booking->chair_id !== $chairId) {
                continue;
            }

            if ($booking->starts_at->lt($end) && $booking->blocked_ends_at->gt($start)) {
                return true;
            }
        }

        return false;
    }
}
