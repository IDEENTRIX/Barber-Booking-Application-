<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\BarberPanelProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    BarberPanelProvider::class,
];
