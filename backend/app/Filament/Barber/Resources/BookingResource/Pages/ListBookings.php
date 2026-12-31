<?php

namespace App\Filament\Barber\Resources\BookingResource\Pages;

use App\Filament\Barber\Resources\BookingResource;
use Filament\Resources\Pages\ListRecords;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;
}
