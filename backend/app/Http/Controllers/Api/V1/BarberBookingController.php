<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Exceptions\InvalidBookingTransitionException;
use App\Exceptions\NoShowGracePeriodException;
use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CancelBookingRequest;
use App\Http\Requests\Api\V1\RescheduleBookingRequest;
use App\Http\Requests\Api\V1\StoreManualBookingRequest;
use App\Http\Resources\Api\V1\BarberBookingResource;
use App\Jobs\IssueDepositRefundJob;
use App\Jobs\IssueDepositTransferJob;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingNotificationService;
use App\Services\BookingService;
use App\Services\BookingStateMachine;
use App\Services\DepositService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class BarberBookingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->isShopOwner() && ! $user->isBarber()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $query = Booking::query()->with(['shop', 'transfers'])->orderBy('starts_at');

        if ($user->isShopOwner()) {
            $shop = $user->ownedShop()->first();
            if ($shop === null) {
                return response()->json(['message' => 'Shop not found.'], 404);
            }
            $query->where('shop_id', $shop->id);
        } else {
            $chairIds = $user->assignedChairs()->pluck('id');
            $query->whereIn('chair_id', $chairIds);
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        return BarberBookingResource::collection($query->paginate(20));
    }

    public function show(Booking $booking): BarberBookingResource
    {
        Gate::authorize('viewAsBarber', $booking);

        $booking->load(['shop', 'transfers']);

        return new BarberBookingResource($booking);
    }

    public function storeManual(
        StoreManualBookingRequest $request,
        BookingService $bookingService,
        BookingNotificationService $notifications,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        /** @var array<string, mixed> $data */
        $data = $request->validated();

        /** @var Chair|null $chair */
        $chair = $actor->isShopOwner()
            ? $actor->ownedShop?->chairs()->with('shop')->whereKey((int) $data['chair_id'])->first()
            : $actor->assignedChairs()->with('shop')->whereKey((int) $data['chair_id'])->first();

        if ($chair === null) {
            return response()->json(['message' => 'Chair not found for this account.'], 403);
        }

        $shop = $chair->shop;
        /** @var Service|null $service */
        $service = $shop->services()->where('is_active', true)->find((int) $data['service_id']);
        if ($service === null) {
            return response()->json(['message' => 'Service not found at this shop.'], 404);
        }

        try {
            $booking = $bookingService->createManual(
                $actor,
                $shop,
                $chair,
                $service,
                CarbonImmutable::parse((string) $data['starts_at'])->utc(),
                (string) $data['client_name'],
                isset($data['client_phone']) ? (string) $data['client_phone'] : null,
                isset($data['client_email']) ? (string) $data['client_email'] : null,
                isset($data['notes']) ? (string) $data['notes'] : null,
                (bool) ($data['sms_consent_given'] ?? false),
            );
        } catch (SlotUnavailableException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        $notifications->scheduleBookingConfirmed($booking);
        $booking->load(['shop', 'transfers']);

        return (new BarberBookingResource($booking))
            ->response()
            ->setStatusCode(201);
    }

    public function confirm(Request $request, Booking $booking, BookingStateMachine $stateMachine): BarberBookingResource|JsonResponse
    {
        return $this->transitionBooking($request, $booking, BookingStatus::Confirmed, $stateMachine);
    }

    public function complete(Request $request, Booking $booking, BookingStateMachine $stateMachine): BarberBookingResource|JsonResponse
    {
        return $this->transitionBooking($request, $booking, BookingStatus::Completed, $stateMachine);
    }

    public function noShow(
        Request $request,
        Booking $booking,
        BookingService $bookingService,
        DepositService $depositService,
        BookingNotificationService $notifications,
    ): BarberBookingResource|JsonResponse {
        Gate::authorize('manageAsBarber', $booking);

        /** @var User $actor */
        $actor = $request->user();
        $reason = $request->filled('reason') ? (string) $request->input('reason') : null;

        try {
            $updated = $bookingService->markNoShow($booking, $actor, $reason);
        } catch (NoShowGracePeriodException|InvalidBookingTransitionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        if ($updated->deposit_minor_snapshot > 0 && $updated->deposit_status === DepositStatus::Paid) {
            $depositService->scheduleNoShowTransfer($updated);
            IssueDepositTransferJob::dispatch($updated->id, 'no_show')
                ->delay($updated->no_show_transfer_due_at ?? now('UTC')->addHours(24))
                ->afterCommit();
        }

        $notifications->scheduleBookingNoShow($updated);
        $updated->load(['shop', 'transfers']);

        return new BarberBookingResource($updated);
    }

    public function undoNoShow(
        Request $request,
        Booking $booking,
        BookingService $bookingService,
        DepositService $depositService,
        BookingNotificationService $notifications,
    ): BarberBookingResource|JsonResponse {
        Gate::authorize('manageAsBarber', $booking);

        /** @var User $actor */
        $actor = $request->user();
        $reason = $request->filled('reason') ? (string) $request->input('reason') : null;

        try {
            $updated = $bookingService->undoNoShow($booking, $actor, $reason);
        } catch (InvalidBookingTransitionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (SlotUnavailableException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        $depositService->recordNoShowReversedLedger($updated, $actor->id, $actor->role->value, $reason);
        $notifications->scheduleNoShowReversed($updated);
        $updated->load(['shop', 'transfers']);

        return new BarberBookingResource($updated);
    }

    public function cancel(CancelBookingRequest $request, Booking $booking, BookingStateMachine $stateMachine): BarberBookingResource|JsonResponse
    {
        return $this->transitionBooking($request, $booking, BookingStatus::Cancelled, $stateMachine, $request->validated('reason'));
    }

    public function reschedule(
        RescheduleBookingRequest $request,
        Booking $booking,
        BookingService $bookingService,
        BookingNotificationService $notifications,
    ): BarberBookingResource|JsonResponse {
        Gate::authorize('manageAsBarber', $booking);

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{chair_id: int, starts_at: string, reason?: string|null} $data */
        $data = $request->validated();
        $chair = Chair::query()->findOrFail($data['chair_id']);
        $newStartsAtUtc = CarbonImmutable::parse($data['starts_at'])->utc();

        try {
            $updated = $bookingService->reschedule(
                $booking,
                $chair,
                $newStartsAtUtc,
                $actor,
                enforceCutoff: false,
                reason: $data['reason'] ?? null,
            );
        } catch (InvalidBookingTransitionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (SlotUnavailableException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        $notifications->scheduleBookingRescheduled($updated);
        $updated->load(['shop', 'transfers']);

        return new BarberBookingResource($updated);
    }

    private function transitionBooking(
        Request $request,
        Booking $booking,
        BookingStatus $to,
        BookingStateMachine $stateMachine,
        ?string $reason = null,
    ): BarberBookingResource|JsonResponse {
        Gate::authorize('manageAsBarber', $booking);

        /** @var User $actor */
        $actor = $request->user();

        $wasPaidDeposit = $booking->deposit_minor_snapshot > 0
            && $booking->deposit_status === DepositStatus::Paid;

        try {
            $updated = $stateMachine->transition($booking, $to, $actor->role->value, $actor, $reason);
        } catch (InvalidBookingTransitionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        if ($updated->deposit_minor_snapshot > 0) {
            match ($to) {
                BookingStatus::Completed => IssueDepositTransferJob::dispatch($updated->id, 'completed')->afterCommit(),
                BookingStatus::NoShow => IssueDepositTransferJob::dispatch($updated->id, 'no_show')->afterCommit(),
                BookingStatus::Cancelled => $this->queueBarberRefundIfPaid($updated, $wasPaidDeposit),
                default => null,
            };
        }

        if ($to === BookingStatus::Cancelled) {
            app(BookingNotificationService::class)->scheduleBookingCancelled($updated);
        }

        $updated->load(['shop', 'transfers']);

        return new BarberBookingResource($updated);
    }

    private function queueBarberRefundIfPaid(Booking $booking, bool $wasPaidDeposit): void
    {
        if (! $wasPaidDeposit) {
            return;
        }

        $booking->deposit_status = DepositStatus::RefundPending;
        $booking->save();

        IssueDepositRefundJob::dispatch($booking->id, 'barber_cancel')->afterCommit();
    }
}
