<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Enums\TransferStatus;
use App\Models\StripeTransfer;
use App\Services\DepositService;
use Illuminate\Console\Command;

class ProcessDueTransfersCommand extends Command
{
    protected $signature = 'deposits:process-due-transfers';

    protected $description = 'Executes pending no-show deposit transfers whose 24-hour review hold has elapsed.';

    public function handle(DepositService $depositService): int
    {
        $processed = 0;

        StripeTransfer::query()
            ->with('booking.shop')
            ->where('status', TransferStatus::Pending->value)
            ->whereNotNull('scheduled_for')
            ->where('scheduled_for', '<=', now('UTC'))
            ->orderBy('id')
            ->chunkById(50, function ($transfers) use ($depositService, &$processed): void {
                foreach ($transfers as $transfer) {
                    $booking = $transfer->booking;
                    if ($booking->status !== BookingStatus::NoShow) {
                        continue;
                    }

                    $depositService->initiateTransfer($booking, $transfer->reason);
                    $processed++;
                }
            });

        $this->info("Processed {$processed} due transfer(s).");

        return self::SUCCESS;
    }
}
