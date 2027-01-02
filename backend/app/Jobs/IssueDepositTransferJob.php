<?php

namespace App\Jobs;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\DepositService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class IssueDepositTransferJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $bookingId,
        public readonly string $outcome,
    ) {}

    public function handle(DepositService $depositService): void
    {
        $booking = Booking::query()->with('shop')->find($this->bookingId);

        if ($booking === null) {
            return;
        }

        if ($this->outcome === 'no_show') {
            if ($booking->status !== BookingStatus::NoShow) {
                return;
            }
            if ($booking->no_show_transfer_due_at !== null && $booking->no_show_transfer_due_at->gt(now('UTC'))) {
                return;
            }
        }

        $depositService->initiateTransfer($booking, $this->outcome);
    }
}
