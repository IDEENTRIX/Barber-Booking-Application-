<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Exceptions\CancellationCutoffPassedException;
use App\Exceptions\InvalidBookingTransitionException;
use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CancelBookingRequest;
use App\Http\Requests\Api\V1\CreateBookingRequest;
use App\Http\Requests\Api\V1\RescheduleBookingRequest;
use App\Http\Resources\Api\V1\BookingResource;
use App\Jobs\IssueDepositRefundJob;
use App\Jobs\IssueDepositTransferJob;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\Service;
use App\Models\Shop;
use App\Models\User;
use App\Services\BookingNotificationService;
use App\Services\BookingService;
use App\Services\BookingStateMachine;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ClientBookingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $bookings = Booking::query()
            ->where('client_user_id', $user->id)
            ->orderByDesc('starts_at')
            ->paginate(20);

        return BookingResource::collection($bookings);
    }

    public function show(Booking $booking): BookingResource
    {
        Gate::authorize('viewAsClient', $booking);

        return new BookingResource($booking);
    }

    public function store(CreateBookingRequest $request, BookingService $bookingService): JsonResponse
    {
        /** @var User $client */
        $client = $request->user();

        /** @var array{shop_id: int, chair_id: int, service_id: int, starts_at: string, notes?: string|null} $data */
        $data = $request->validated();

        $shop = Shop::query()->findOrFail($data['shop_id']);
        $chair = Chair::query()->findOrFail($data['chair_id']);
        $service = Service::query()->findOrFail($data['service_id']);
        $startsAtUtc = CarbonImmutable::parse($data['starts_at'])->utc();

        try {
            $booking = $bookingService->createHold(
                $client,
                $shop,
                $chair,
                $service,
                $startsAtUtc,
                $data['notes'] ?? null,
            );
        } catch (SlotUnavailableException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return (new BookingResource($booking))
            ->response()
            ->setStatusCode(201);
    }

    public function reschedule(
        RescheduleBookingRequest $request,
        Booking $booking,
        BookingService $bookingService,
        BookingNotificationService $notifications,
    ): BookingResource|JsonResponse {
        Gate::authorize('rescheduleAsClient', $booking);

        /** @var User $client */
        $client = $request->user();

        /** @var array{chair_id: int, starts_at: string, reason?: string|null} $data */
        $data = $request->validated();
        $chair = Chair::query()->findOrFail($data['chair_id']);
        $newStartsAtUtc = CarbonImmutable::parse($data['starts_at'])->utc();

        try {
            $updated = $bookingService->reschedule(
                $booking,
                $chair,
                $newStartsAtUtc,
                $client,
                enforceCutoff: true,
                reason: $data['reason'] ?? null,
            );
        } catch (CancellationCutoffPassedException|InvalidBookingTransitionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (SlotUnavailableException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        $notifications->scheduleBookingRescheduled($updated);

        return new BookingResource($updated);
    }

    public function cancel(
        CancelBookingRequest $request,
        Booking $booking,
        BookingStateMachine $stateMachine,
        BookingNotificationService $notifications,
    ): BookingResource|JsonResponse {
        Gate::authorize('cancelAsClient', $booking);

        /** @var User $client */
        $client = $request->user();

        $wasPaidDeposit = $booking->deposit_minor_snapshot > 0
            && in_array($booking->status, [BookingStatus::Booked, BookingStatus::Confirmed], true)
            && $booking->deposit_status === DepositStatus::Paid;

        $withinFreeWindow = $booking->isWithinFreeCancellationWindow();

        try {
            $updated = $stateMachine->transition(
                $booking,
                BookingStatus::Cancelled,
                'client',
                $client,
                $request->validated('reason'),
            );
        } catch (InvalidBookingTransitionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $depositOutcome = 'none';

        if ($wasPaidDeposit) {
            if ($withinFreeWindow) {
                $updated->deposit_status = DepositStatus::RefundPending;
                $updated->save();
                IssueDepositRefundJob::dispatch($updated->id, 'client_cancel')->afterCommit();
                $depositOutcome = 'refund_pending';
            } else {
                $updated->deposit_status = DepositStatus::Kept;
                $updated->save();
                IssueDepositTransferJob::dispatch($updated->id, 'late_cancel')->afterCommit();
                $depositOutcome = 'kept';
            }
        }

        $notifications->scheduleBookingCancelled($updated);

        return (new BookingResource($updated))
            ->additional(['meta' => ['deposit_outcome' => $depositOutcome]]);
    }
}
