<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Services\DepositService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class IssueDepositRefundJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $bookingId,
        public readonly string $reason,
    ) {}

    public function handle(DepositService $depositService): void
    {
        $booking = Booking::query()->find($this->bookingId);

        if ($booking === null) {
            return;
        }

        $depositService->initiateRefund($booking, $this->reason);
    }
}
