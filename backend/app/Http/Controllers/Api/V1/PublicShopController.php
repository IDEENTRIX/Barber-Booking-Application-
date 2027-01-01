<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AvailabilityRequest;
use App\Http\Resources\Api\V1\ShopResource;
use App\Http\Resources\Api\V1\SpecialtyResource;
use App\Models\Chair;
use App\Models\Service;
use App\Models\Shop;
use App\Models\Specialty;
use App\Services\AvailabilityService;
use App\Services\ShopAvailabilitySummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class PublicShopController extends Controller
{
    public function specialties(): AnonymousResourceCollection
    {
        $specialties = Specialty::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return SpecialtyResource::collection($specialties);
    }

    public function index(Request $request, ShopAvailabilitySummaryService $summaryService): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'city' => ['nullable', 'string', 'max:120'],
            'specialty' => ['nullable', 'string', 'max:64'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'radius_km' => ['nullable', 'numeric', 'min:1', 'max:200'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Shop::query()
            ->where('is_published', true)
            ->with([
                'specialties',
                'photos',
                'services' => fn ($q) => $q->where('is_active', true),
            ])
            ->withCount(['chairs' => fn ($q) => $q->where('is_active', true)]);

        if (isset($validated['city']) && $validated['city'] !== '') {
            $city = strtolower((string) $validated['city']);
            $query->whereRaw('LOWER(city) = ?', [$city]);
        }

        if (isset($validated['specialty']) && $validated['specialty'] !== '') {
            $specialty = strtolower((string) $validated['specialty']);
            $query->whereHas('specialties', fn ($q) => $q->where('slug', $specialty));
        }

        if (isset($validated['lat'], $validated['lng'])) {
            $lat = (float) $validated['lat'];
            $lng = (float) $validated['lng'];
            $radiusKm = isset($validated['radius_km']) ? (float) $validated['radius_km'] : 25.0;

            if (DB::getDriverName() === 'pgsql') {
                $query->whereNotNull('location')
                    ->whereRaw(
                        'ST_DWithin(location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)',
                        [$lng, $lat, $radiusKm * 1000],
                    );
            } else {
                // Bounding-box fallback for non-PostGIS local test runs
                $latDelta = $radiusKm / 111.0;
                $cosLat = max(0.01, abs(cos(deg2rad($lat))));
                $lngDelta = $radiusKm / (111.0 * $cosLat);
                $query->whereBetween('latitude', [$lat - $latDelta, $lat + $latDelta])
                    ->whereBetween('longitude', [$lng - $lngDelta, $lng + $lngDelta]);
            }
        }

        $perPage = isset($validated['per_page']) ? (int) $validated['per_page'] : 20;
        $shops = $query->orderBy('name')->paginate($perPage);

        foreach ($shops as $shop) {
            $shop->setAttribute('availability_summary', $summaryService->summarize($shop));
        }

        return ShopResource::collection($shops);
    }

    public function show(string $slug, ShopAvailabilitySummaryService $summaryService): ShopResource
    {
        $shop = Shop::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->with([
                'specialties',
                'services' => fn ($query) => $query->where('is_active', true),
                'chairs' => fn ($query) => $query->where('is_active', true),
                'hours',
                'photos',
            ])
            ->withCount(['chairs' => fn ($q) => $q->where('is_active', true)])
            ->firstOrFail();

        $shop->setAttribute('availability_summary', $summaryService->summarize($shop));

        return new ShopResource($shop);
    }

    public function availability(AvailabilityRequest $request, string $slug, AvailabilityService $availability): JsonResponse
    {
        $shop = Shop::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        /** @var array{service_id: int, date: string, chair_id?: int|null} $data */
        $data = $request->validated();

        $service = Service::query()
            ->where('shop_id', $shop->id)
            ->where('is_active', true)
            ->findOrFail($data['service_id']);

        $chair = null;
        if (isset($data['chair_id'])) {
            $chair = Chair::query()
                ->where('shop_id', $shop->id)
                ->where('is_active', true)
                ->findOrFail($data['chair_id']);
        }

        return response()->json([
            'shop_slug' => $shop->slug,
            'timezone' => $shop->timezone,
            'date' => $data['date'],
            'service_id' => $service->id,
            'duration_minutes' => $service->duration_minutes,
            'slots' => $availability->getSlots($shop, $service, $data['date'], $chair),
        ]);
    }
}
