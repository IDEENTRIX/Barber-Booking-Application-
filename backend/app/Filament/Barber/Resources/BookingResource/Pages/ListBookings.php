<?php

namespace App\Filament\Barber\Resources\BookingResource\Pages;

use App\Exceptions\SlotUnavailableException;
use App\Filament\Barber\Resources\BookingResource;
use App\Models\Chair;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingNotificationService;
use App\Services\BookingService;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add_manual_booking')
                ->label('Add Manual Booking')
                ->icon(Heroicon::OutlinedPlus)
                ->schema([
                    TextInput::make('client_name')->label('Client Name')->required()->maxLength(120),
                    TextInput::make('client_phone')->label('Client Phone (optional)')->tel()->maxLength(25),
                    TextInput::make('client_email')->label('Client Email (optional)')->email()->maxLength(255),
                    Select::make('chair_id')
                        ->label('Chair')
                        ->required()
                        ->options(function (): array {
                            /** @var User $user */
                            $user = Auth::user();
                            if ($user->isShopOwner() && $user->ownedShop !== null) {
                                return $user->ownedShop->chairs()->where('is_active', true)->pluck('display_name', 'id')->all();
                            }

                            return $user->assignedChairs()->where('is_active', true)->pluck('display_name', 'id')->all();
                        }),
                    Select::make('service_id')
                        ->label('Service')
                        ->required()
                        ->options(function (): array {
                            /** @var User $user */
                            $user = Auth::user();
                            $shop = $user->isShopOwner() ? $user->ownedShop : $user->assignedChairs()->with('shop')->first()?->shop;
                            if ($shop === null) {
                                return [];
                            }

                            return $shop->services()->where('is_active', true)->pluck('name', 'id')->all();
                        }),
                    DateTimePicker::make('starts_at')
                        ->label('Start Time (UTC)')
                        ->required()
                        ->default(now('UTC')->addHour()->startOfHour()),
                    Toggle::make('sms_consent_given')
                        ->label('Client gave consent to receive SMS confirmations/reminders')
                        ->default(false),
                    Textarea::make('notes')->label('Notes')->maxLength(1000),
                ])
                ->action(function (array $data): void {
                    /** @var User $actor */
                    $actor = Auth::user();
                    /** @var Chair|null $chair */
                    $chair = $actor->isShopOwner()
                        ? $actor->ownedShop?->chairs()->with('shop')->whereKey((int) $data['chair_id'])->first()
                        : $actor->assignedChairs()->with('shop')->whereKey((int) $data['chair_id'])->first();

                    if ($chair === null) {
                        Notification::make()->title('Selected chair is not accessible')->danger()->send();

                        return;
                    }

                    $shop = $chair->shop;
                    /** @var Service|null $service */
                    $service = $shop->services()->where('is_active', true)->find((int) $data['service_id']);
                    if ($service === null) {
                        Notification::make()->title('Selected service is not available')->danger()->send();

                        return;
                    }

                    $rawPhone = isset($data['client_phone']) ? trim((string) $data['client_phone']) : '';
                    $phone = $rawPhone !== '' ? PhoneNumber::normalize($rawPhone) : null;
                    if ($phone !== null && ! preg_match('/^\+[1-9]\d{6,14}$/', $phone)) {
                        Notification::make()->title(PhoneNumber::validationMessage())->danger()->send();

                        return;
                    }

                    try {
                        $booking = app(BookingService::class)->createManual(
                            $actor,
                            $shop,
                            $chair,
                            $service,
                            CarbonImmutable::parse((string) $data['starts_at'])->utc(),
                            (string) $data['client_name'],
                            $phone,
                            isset($data['client_email']) ? (string) $data['client_email'] : null,
                            isset($data['notes']) ? (string) $data['notes'] : null,
                            (bool) ($data['sms_consent_given'] ?? false),
                        );
                    } catch (SlotUnavailableException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();

                        return;
                    }

                    app(BookingNotificationService::class)->scheduleBookingConfirmed($booking);
                    Notification::make()->title("Manual booking {$booking->booking_ref} added (no deposit)")->success()->send();
                }),
        ];
    }
}
