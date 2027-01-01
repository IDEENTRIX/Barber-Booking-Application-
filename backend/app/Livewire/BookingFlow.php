<?php

namespace App\Livewire;

use App\Exceptions\SlotUnavailableException;
use App\Models\Chair;
use App\Models\Service;
use App\Models\Shop;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\DepositService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Throwable;

class BookingFlow extends Component
{
    public Shop $shop;

    public ?int $serviceId = null;

    public string $date = '';

    public string $selectedSlotKey = '';

    public string $notes = '';

    public ?string $errorMessage = null;

    public ?string $bookingRef = null;

    public ?string $clientSecret = null;

    public ?string $holdExpiresAt = null;

    /** @var list<array{chair_id: int, chair_name: string, starts_at: string, ends_at: string, local_starts_at: string, local_ends_at: string}> */
    public array $availableSlots = [];

    public function mount(Shop $shop): void
    {
        $this->shop = $shop;
        $this->date = now($shop->timezone)->addDay()->format('Y-m-d');

        $firstService = $shop->services()->where('is_active', true)->first();
        $this->serviceId = $firstService?->id;

        $this->loadSlots();
    }

    public function updatedServiceId(): void
    {
        $this->selectedSlotKey = '';
        $this->loadSlots();
    }

    public function updatedDate(): void
    {
        $this->selectedSlotKey = '';
        $this->loadSlots();
    }

    public function loadSlots(): void
    {
        $this->errorMessage = null;
        $this->availableSlots = [];

        if ($this->serviceId === null || $this->date === '') {
            return;
        }

        /** @var Service|null $service */
        $service = $this->shop->services()->where('is_active', true)->find($this->serviceId);
        if ($service === null) {
            return;
        }

        $this->availableSlots = app(AvailabilityService::class)->getSlots($this->shop, $service, $this->date);
    }

    public function selectSlot(string $key): void
    {
        $validKeys = array_map(
            static fn (array $slot): string => $slot['chair_id'].'|'.$slot['starts_at'],
            $this->availableSlots,
        );

        if (! in_array($key, $validKeys, true)) {
            $this->errorMessage = 'That time slot is no longer available. Please select another.';

            return;
        }

        $this->selectedSlotKey = $key;
        $this->errorMessage = null;
    }

    public function submitHold(): void
    {
        $this->errorMessage = null;

        /** @var User|null $client */
        $client = Auth::guard('web')->user();
        if ($client === null) {
            $this->errorMessage = 'Please sign in before holding a slot.';

            return;
        }

        if ($this->serviceId === null || $this->selectedSlotKey === '' || ! str_contains($this->selectedSlotKey, '|')) {
            $this->errorMessage = 'Select a service and an open time slot.';

            return;
        }

        [$chairIdStr, $startsAt] = explode('|', $this->selectedSlotKey, 2);

        /** @var Service|null $service */
        $service = $this->shop->services()->where('is_active', true)->find($this->serviceId);
        /** @var Chair|null $chair */
        $chair = $this->shop->chairs()->where('is_active', true)->find((int) $chairIdStr);

        if ($service === null || $chair === null) {
            $this->errorMessage = 'Selected service or chair is unavailable.';

            return;
        }

        try {
            $booking = app(BookingService::class)->createHold(
                $client,
                $this->shop,
                $chair,
                $service,
                CarbonImmutable::parse($startsAt)->utc(),
                trim($this->notes) !== '' ? trim($this->notes) : null,
            );
        } catch (SlotUnavailableException $e) {
            $this->errorMessage = $e->getMessage();
            $this->loadSlots();

            return;
        }

        $this->bookingRef = $booking->booking_ref;
        $this->holdExpiresAt = $booking->hold_expires_at?->setTimezone($this->shop->timezone)->format('g:i A');

        if ($booking->deposit_minor_snapshot > 0 && config('services.stripe.secret')) {
            try {
                $intent = app(DepositService::class)->createPaymentIntent($booking);
                $this->clientSecret = $intent['client_secret'];
            } catch (Throwable) {
                $this->errorMessage = 'Slot held, but payment initialization failed. Retry from My Bookings.';
            }
        }
    }

    public function render(): View
    {
        return view('livewire.booking-flow', [
            'services' => $this->shop->services()->where('is_active', true)->get(),
            'stripeKey' => (string) config('services.stripe.key', ''),
        ]);
    }
}
