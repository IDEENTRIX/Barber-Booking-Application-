<?php

namespace App\Filament\Barber\Resources\ChairResource\Pages;

use App\Filament\Barber\Resources\ChairResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateChair extends CreateRecord
{
    protected static string $resource = ChairResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        /** @var User $user */
        $user = Auth::user();
        $data['shop_id'] = $user->ownedShop()->firstOrFail()->id;

        return $data;
    }
}
