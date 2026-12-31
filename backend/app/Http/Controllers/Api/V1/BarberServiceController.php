<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreServiceRequest;
use App\Http\Requests\Api\V1\UpdateServiceRequest;
use App\Http\Resources\Api\V1\ServiceResource;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BarberServiceController extends Controller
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

        return ServiceResource::collection($shop->services()->get());
    }

    public function store(StoreServiceRequest $request): JsonResponse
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
        $data['currency_code'] = isset($data['currency_code'])
            ? strtoupper((string) $data['currency_code'])
            : $shop->currency_code;

        $service = $shop->services()->create($data);

        return (new ServiceResource($service))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateServiceRequest $request, Service $service): ServiceResource
    {
        Gate::authorize('update', $service);

        /** @var array<string, mixed> $data */
        $data = $request->validated();

        if (isset($data['currency_code'])) {
            $data['currency_code'] = strtoupper((string) $data['currency_code']);
        }

        $service->fill($data);
        $service->save();

        return new ServiceResource($service);
    }

    public function destroy(Service $service): Response
    {
        Gate::authorize('delete', $service);
        $service->delete();

        return response()->noContent();
    }
}
