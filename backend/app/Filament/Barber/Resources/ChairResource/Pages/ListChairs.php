<?php

namespace App\Filament\Barber\Resources\ChairResource\Pages;

use App\Filament\Barber\Resources\ChairResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListChairs extends ListRecords
{
    protected static string $resource = ChairResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
