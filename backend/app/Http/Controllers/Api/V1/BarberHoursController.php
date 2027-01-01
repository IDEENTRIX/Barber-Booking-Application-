<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ExceptionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreScheduleExceptionRequest;
use App\Http\Requests\Api\V1\UpsertShopHoursRequest;
use App\Http\Resources\Api\V1\ScheduleExceptionResource;
use App\Http\Resources\Api\V1\ShopHourResource;
use App\Models\Chair;
use App\Models\ScheduleException;
use App\Models\Shop;
use App\Models\User;
use App\Services\ScheduleExceptionConflictService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BarberHoursController extends Controller
{
    public function show(Request $request): AnonymousResourceCollection|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $shop = $user->ownedShop;

        if ($shop === null) {
            return response()->json(['message' => 'Shop not found.'], 404);
        }

        Gate::authorize('manage', $shop);

        return ShopHourResource::collection($shop->hours()->get());
    }

    public function upsert(UpsertShopHoursRequest $request): AnonymousResourceCollection|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $shop = $user->ownedShop;

        if ($shop === null) {
            return response()->json(['message' => 'Shop not found.'], 404);
        }

        Gate::authorize('manage', $shop);

        /** @var array<int, array{day_of_week: int, is_closed: bool, open_time?: string|null, close_time?: string|null}> $entries */
        $entries = $request->validated('hours');

        DB::transaction(function () use ($shop, $entries): void {
            foreach ($entries as $entry) {
                $isClosed = (bool) $entry['is_closed'];

                $shop->hours()->updateOrCreate(
                    ['day_of_week' => (int) $entry['day_of_week']],
                    [
                        'is_closed' => $isClosed,
                        'open_time' => $isClosed ? null : ($entry['open_time'] ?? null),
                        'close_time' => $isClosed ? null : ($entry['close_time'] ?? null),
                    ],
                );
            }
        });

        return ShopHourResource::collection($shop->hours()->get());
    }

    public function exceptions(Request $request): AnonymousResourceCollection|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->role->canAccessBarberDashboard()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($user->isShopOwner()) {
            $shop = $user->ownedShop;
            if ($shop === null) {
                return response()->json(['message' => 'Shop not found.'], 404);
            }
            Gate::authorize('manage', $shop);
            $query = $shop->scheduleExceptions();
        } else {
            $chairIds = $user->assignedChairs()->pluck('id');
            $query = ScheduleException::query()->whereIn('chair_id', $chairIds)->orderBy('starts_at');
        }

        if ($request->filled('chair_id')) {
            $query->where('chair_id', (int) $request->query('chair_id'));
        }

        if ($request->filled('from')) {
            $query->where('ends_at', '>', CarbonImmutable::parse((string) $request->query('from'))->utc());
        }

        if ($request->filled('to')) {
            $query->where('starts_at', '<', CarbonImmutable::parse((string) $request->query('to'))->utc());
        }

        return ScheduleExceptionResource::collection($query->get());
    }

    public function previewExceptionConflicts(
        Request $request,
        ScheduleExceptionConflictService $conflictService,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        if (! $user->role->canAccessBarberDashboard()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'chair_id' => ['nullable', 'integer'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        $startsAtUtc = CarbonImmutable::parse((string) $validated['starts_at'])->utc();
        $endsAtUtc = CarbonImmutable::parse((string) $validated['ends_at'])->utc();
        $chairId = isset($validated['chair_id']) ? (int) $validated['chair_id'] : null;

        $shop = $this->resolveShopForTimeOff($user, $chairId);
        if ($shop === null) {
            return response()->json(['message' => 'Shop or chair not found for this user.'], 403);
        }

        return response()->json([
            'warnings' => $conflictService->buildWarningPayload($shop, $startsAtUtc, $endsAtUtc, $chairId),
        ]);
    }

    public function storeException(
        StoreScheduleExceptionRequest $request,
        ScheduleExceptionConflictService $conflictService,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        /** @var array<string, mixed> $data */
        $data = $request->validated();
        $chairId = isset($data['chair_id']) ? (int) $data['chair_id'] : null;
        $shop = $this->resolveShopForTimeOff($user, $chairId);

        if ($shop === null) {
            return response()->json(['message' => 'Shop or chair not found for this user.'], 404);
        }

        $startsAtUtc = CarbonImmutable::parse((string) $data['starts_at'])->utc();
        $endsAtUtc = CarbonImmutable::parse((string) $data['ends_at'])->utc();

        $exception = $shop->scheduleExceptions()->create([
            'chair_id' => $chairId,
            'exception_type' => $data['exception_type'] ?? ExceptionType::Blocked->value,
            'starts_at' => $startsAtUtc,
            'ends_at' => $endsAtUtc,
            'is_closed' => (bool) ($data['is_closed'] ?? true),
            'reason' => $data['reason'] ?? null,
            'created_by_user_id' => $user->id,
        ]);

        $warnings = $conflictService->buildWarningPayload($shop, $startsAtUtc, $endsAtUtc, $chairId);

        return (new ScheduleExceptionResource($exception))
            ->additional(['warnings' => $warnings])
            ->response()
            ->setStatusCode(201);
    }

    public function destroyException(ScheduleException $exception): Response
    {
        Gate::authorize('delete', $exception);
        $exception->delete();

        return response()->noContent();
    }

    private function resolveShopForTimeOff(User $user, ?int $chairId): ?Shop
    {
        if ($user->isShopOwner()) {
            $shop = $user->ownedShop;
            if ($shop === null) {
                return null;
            }
            if ($chairId !== null && ! $shop->chairs()->whereKey($chairId)->exists()) {
                return null;
            }

            return $shop;
        }

        if ($chairId === null) {
            return null;
        }

        /** @var Chair|null $chair */
        $chair = $user->assignedChairs()->with('shop')->whereKey($chairId)->first();

        return $chair?->shop;
    }
}
