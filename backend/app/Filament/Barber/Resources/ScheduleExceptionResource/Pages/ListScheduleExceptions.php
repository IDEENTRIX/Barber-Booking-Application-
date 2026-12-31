<?php

namespace App\Filament\Barber\Resources\ScheduleExceptionResource\Pages;

use App\Filament\Barber\Resources\ScheduleExceptionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListScheduleExceptions extends ListRecords
{
    protected static string $resource = ScheduleExceptionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
