<?php

namespace App\Filament\Barber\Resources\ServiceResource\Pages;

use App\Filament\Barber\Resources\ServiceResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateService extends CreateRecord
{
    protected static string $resource = ServiceResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        /** @var User $user */
        $user = Auth::user();
        $shop = $user->ownedShop()->firstOrFail();

        $data['shop_id'] = $shop->id;
        $data['currency_code'] = $shop->currency_code;

        return $data;
    }
}
