<?php

namespace App\Filament\Barber\Resources\ScheduleExceptionResource\Pages;

use App\Filament\Barber\Resources\ScheduleExceptionResource;
use App\Models\Chair;
use App\Models\ScheduleException;
use App\Models\User;
use App\Services\ScheduleExceptionConflictService;
use Carbon\CarbonImmutable;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class EditScheduleException extends EditRecord
{
    protected static string $resource = ScheduleExceptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->isShopOwner()) {
            $shop = $user->ownedShop()->firstOrFail();

            if (! empty($data['chair_id']) && ! $shop->chairs()->whereKey((int) $data['chair_id'])->exists()) {
                throw ValidationException::withMessages([
                    'chair_id' => 'Selected chair does not belong to your shop.',
                ]);
            }

            $data['shop_id'] = $shop->id;
        } else {
            if (empty($data['chair_id'])) {
                throw ValidationException::withMessages([
                    'chair_id' => 'Please select one of your assigned chairs.',
                ]);
            }

            /** @var Chair|null $chair */
            $chair = $user->assignedChairs()->whereKey((int) $data['chair_id'])->first();
            if ($chair === null) {
                throw ValidationException::withMessages([
                    'chair_id' => 'You can only manage time off on your assigned chair.',
                ]);
            }

            $data['shop_id'] = $chair->shop_id;
        }

        $data['starts_at'] = CarbonImmutable::parse((string) $data['starts_at'])->utc();
        $data['ends_at'] = CarbonImmutable::parse((string) $data['ends_at'])->utc();

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var ScheduleException $exception */
        $exception = $this->record;
        $exception->loadMissing('shop');

        $conflicts = app(ScheduleExceptionConflictService::class)->findConflicts(
            $exception->shop,
            CarbonImmutable::instance($exception->starts_at)->utc(),
            CarbonImmutable::instance($exception->ends_at)->utc(),
            $exception->chair_id,
        );

        if ($conflicts->isEmpty()) {
            return;
        }

        $refs = $conflicts->pluck('booking_ref')->implode(', ');

        Notification::make()
            ->title("Time off updated with {$conflicts->count()} conflicting booking(s)")
            ->body("Existing bookings were NOT cancelled: {$refs}. Please reschedule or cancel them manually.")
            ->warning()
            ->persistent()
            ->send();
    }
}
