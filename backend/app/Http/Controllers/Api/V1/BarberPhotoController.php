<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreShopPhotoRequest;
use App\Http\Requests\Api\V1\UpdateShopPhotoRequest;
use App\Http\Resources\Api\V1\ShopPhotoResource;
use App\Models\ShopPhoto;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class BarberPhotoController extends Controller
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

        return ShopPhotoResource::collection($shop->photos()->get());
    }

    public function store(StoreShopPhotoRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $shop = $user->ownedShop;

        if ($shop === null) {
            return response()->json(['message' => 'Shop not found.'], 404);
        }

        Gate::authorize('manage', $shop);

        /** @var UploadedFile $file */
        $file = $request->file('photo');
        $disk = (string) config('barberflow.photos_disk', 'public');
        $path = $file->store("shops/{$shop->id}", $disk);

        if ($path === false) {
            return response()->json(['message' => 'Failed to store photo.'], 500);
        }

        $isCover = $request->boolean('is_cover', false);

        $photo = DB::transaction(function () use ($shop, $disk, $path, $request, $isCover): ShopPhoto {
            if ($isCover) {
                $shop->photos()->update(['is_cover' => false]);
            }

            /** @var ShopPhoto $created */
            $created = $shop->photos()->create([
                'disk' => $disk,
                'path' => $path,
                'alt_text' => $request->validated('alt_text'),
                'is_cover' => $isCover,
                'sort_order' => (int) ($request->validated('sort_order') ?? 0),
            ]);

            return $created;
        });

        return (new ShopPhotoResource($photo))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateShopPhotoRequest $request, ShopPhoto $photo): ShopPhotoResource
    {
        Gate::authorize('update', $photo);

        /** @var array<string, mixed> $data */
        $data = $request->validated();

        DB::transaction(function () use ($photo, $data): void {
            if (($data['is_cover'] ?? false) === true) {
                $photo->shop->photos()
                    ->whereKeyNot($photo->id)
                    ->update(['is_cover' => false]);
            }

            $photo->fill($data);
            $photo->save();
        });

        return new ShopPhotoResource($photo);
    }

    public function destroy(ShopPhoto $photo): Response
    {
        Gate::authorize('delete', $photo);

        Storage::disk($photo->disk)->delete($photo->path);
        $photo->delete();

        return response()->noContent();
    }
}
