<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreScheduleExceptionRequest;
use App\Http\Requests\Api\V1\UpsertShopHoursRequest;
use App\Http\Resources\Api\V1\ScheduleExceptionResource;
use App\Http\Resources\Api\V1\ShopHourResource;
use App\Models\ScheduleException;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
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
        $shop = $user->ownedShop;

        if ($shop === null) {
            return response()->json(['message' => 'Shop not found.'], 404);
        }

        Gate::authorize('manage', $shop);

        return ScheduleExceptionResource::collection($shop->scheduleExceptions()->get());
    }

    public function storeException(StoreScheduleExceptionRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $shop = $user->ownedShop;

        if ($shop === null) {
            return response()->json(['message' => 'Shop not found.'], 404);
        }

        Gate::authorize('manage', $shop);

        /** @var array<string, mixed> $data */
        $data = $request->validated();
        $data['starts_at'] = Carbon::parse((string) $data['starts_at'])->utc();
        $data['ends_at'] = Carbon::parse((string) $data['ends_at'])->utc();

        $exception = $shop->scheduleExceptions()->create($data);

        return (new ScheduleExceptionResource($exception))
            ->response()
            ->setStatusCode(201);
    }

    public function destroyException(ScheduleException $exception): Response
    {
        Gate::authorize('delete', $exception);
        $exception->delete();

        return response()->noContent();
    }
}
