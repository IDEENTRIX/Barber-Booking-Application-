<?php

namespace App\Http\Controllers\Auth;

use Filament\Auth\Http\Controllers\LogoutController;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Filament\Facades\Filament;

/**
 * Logs out only the active Filament panel guard (admin or barber)
 * so other portal sessions in the same browser stay signed in.
 */
class PanelLogoutController extends LogoutController
{
    public function __invoke(): LogoutResponse
    {
        Filament::auth()->logout();

        session()->regenerateToken();

        return app(LogoutResponse::class);
    }
}
