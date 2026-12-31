<?php

namespace App\Filament\Barber\Resources\ShopPhotoResource\Pages;

use App\Filament\Barber\Resources\ShopPhotoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShopPhotos extends ListRecords
{
    protected static string $resource = ShopPhotoResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
