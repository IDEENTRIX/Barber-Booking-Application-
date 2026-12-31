<?php

namespace App\Filament\Barber\Resources\ScheduleExceptionResource\Pages;

use App\Filament\Barber\Resources\ScheduleExceptionResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CreateScheduleException extends CreateRecord
{
    protected static string $resource = ScheduleExceptionResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        /** @var User $user */
        $user = Auth::user();
        $shop = $user->ownedShop()->firstOrFail();

        if (! empty($data['chair_id']) && ! $shop->chairs()->whereKey((int) $data['chair_id'])->exists()) {
            throw ValidationException::withMessages([
                'chair_id' => 'Selected chair does not belong to your shop.',
            ]);
        }

        $data['shop_id'] = $shop->id;
        $data['starts_at'] = Carbon::parse((string) $data['starts_at'])->utc();
        $data['ends_at'] = Carbon::parse((string) $data['ends_at'])->utc();

        return $data;
    }
}
