<?php

namespace App\Filament\Barber\Resources\ShopPhotoResource\Pages;

use App\Filament\Barber\Resources\ShopPhotoResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateShopPhoto extends CreateRecord
{
    protected static string $resource = ShopPhotoResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        /** @var User $user */
        $user = Auth::user();
        $shop = $user->ownedShop()->firstOrFail();

        if (($data['is_cover'] ?? false) === true) {
            $shop->photos()->update(['is_cover' => false]);
        }

        $data['shop_id'] = $shop->id;
        $data['disk'] = (string) config('barberflow.photos_disk', 'public');

        return $data;
    }
}
