<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreChairRequest;
use App\Http\Requests\Api\V1\UpdateChairRequest;
use App\Http\Resources\Api\V1\ChairResource;
use App\Models\Chair;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BarberChairController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $shop = $user->ownedShop;

        if ($shop === null) {
            return response()->json(['message' => 'Shop not found.'], 404);
        }

        Gate::authorize('manage', $shop);

        return ChairResource::collection($shop->chairs()->get());
    }

    public function store(StoreChairRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $shop = $user->ownedShop;

        if ($shop === null) {
            return response()->json(['message' => 'Shop not found.'], 404);
        }

        Gate::authorize('manage', $shop);

        $chair = $shop->chairs()->create($request->validated());

        return (new ChairResource($chair))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateChairRequest $request, Chair $chair): ChairResource
    {
        Gate::authorize('update', $chair);
        $chair->fill($request->validated());
        $chair->save();

        return new ChairResource($chair);
    }

    public function destroy(Chair $chair): Response
    {
        Gate::authorize('delete', $chair);
        $chair->delete();

        return response()->noContent();
    }
}
