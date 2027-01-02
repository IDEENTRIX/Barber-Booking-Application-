<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreShopRequest;
use App\Http\Requests\Api\V1\UpdateShopRequest;
use App\Http\Resources\Api\V1\ShopResource;
use App\Models\PlatformAuditLog;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class BarberShopController extends Controller
{
    public function show(Request $request): ShopResource|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $shop = $user->ownedShop()->first();

        if ($shop === null) {
            return response()->json(['message' => 'Shop not found.'], 404);
        }

        Gate::authorize('manage', $shop);

        $shop->load(['specialties', 'services', 'chairs', 'hours', 'photos']);

        return new ShopResource($shop);
    }

    public function store(StoreShopRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('create', Shop::class);

        if ($user->ownedShop()->exists()) {
            return response()->json(['message' => 'Owner already has a shop.'], 409);
        }

        /** @var array<string, mixed> $data */
        $data = $request->validated();
        $specialtyIds = $data['specialty_ids'] ?? null;
        unset($data['specialty_ids']);

        $data['country_code'] = strtoupper((string) $data['country_code']);
        $data['currency_code'] = strtoupper((string) $data['currency_code']);
        $data['slug'] = $data['slug'] ?? $this->generateUniqueSlug((string) $data['name']);

        $shop = new Shop($data);
        $shop->owner_id = $user->id;
        $shop->save();

        if (is_array($specialtyIds)) {
            $shop->specialties()->sync($specialtyIds);
        }

        $shop->load(['specialties', 'services', 'chairs', 'hours', 'photos']);

        return (new ShopResource($shop))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateShopRequest $request): ShopResource|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $shop = $user->ownedShop()->first();

        if ($shop === null) {
            return response()->json(['message' => 'Shop not found.'], 404);
        }

        Gate::authorize('update', $shop);

        /** @var array<string, mixed> $data */
        $data = $request->validated();
        $specialtyIds = $data['specialty_ids'] ?? null;
        unset($data['specialty_ids']);

        if (isset($data['country_code'])) {
            $data['country_code'] = strtoupper((string) $data['country_code']);
        }

        if (isset($data['currency_code'])) {
            $data['currency_code'] = strtoupper((string) $data['currency_code']);
        }

        $watchedPolicyFields = [
            'free_cancellation_cutoff_minutes',
            'buffer_minutes',
            'min_notice_minutes',
            'max_advance_days',
            'no_show_grace_minutes',
        ];
        $before = $shop->only($watchedPolicyFields);

        $shop->fill($data);
        $shop->save();

        $after = $shop->only($watchedPolicyFields);
        if ($before !== $after) {
            PlatformAuditLog::query()->create([
                'admin_user_id' => $user->id,
                'action' => 'shop_policy_updated',
                'subject_type' => Shop::class,
                'subject_id' => $shop->id,
                'metadata' => [
                    'actor_role' => $user->role->value,
                    'before' => $before,
                    'after' => $after,
                ],
                'created_at' => now('UTC')->toImmutable(),
            ]);
        }

        if (is_array($specialtyIds)) {
            $shop->specialties()->sync($specialtyIds);
        }

        $shop->load(['specialties', 'services', 'chairs', 'hours', 'photos']);

        return new ShopResource($shop);
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $base = $base !== '' ? $base : 'barbershop';
        $slug = $base;
        $suffix = 2;

        while (Shop::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
