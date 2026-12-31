<?php

namespace App\Filament\Barber\Pages;

use App\Models\Shop;
use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HoursPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'Weekly Hours';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.barber.pages.hours-page';

    /** @var array<int, array{day_of_week: int, label: string, is_closed: bool, open_time: string, close_time: string}> */
    public array $days = [];

    private const DAY_LABELS = [
        0 => 'Sunday',
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
    ];

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->isShopOwner() && $user->ownedShop()->exists();
    }

    public function mount(): void
    {
        $shop = $this->getShop();
        $existing = $shop->hours()->get()->keyBy('day_of_week');

        $rows = [];
        foreach (self::DAY_LABELS as $day => $label) {
            $hour = $existing->get($day);
            $rows[$day] = [
                'day_of_week' => $day,
                'label' => $label,
                'is_closed' => $hour !== null ? $hour->is_closed : ($day === 0),
                'open_time' => $hour?->open_time !== null ? substr($hour->open_time, 0, 5) : '09:00',
                'close_time' => $hour?->close_time !== null ? substr($hour->close_time, 0, 5) : '18:00',
            ];
        }

        $this->days = $rows;
    }

    public function save(): void
    {
        $shop = $this->getShop();

        foreach ($this->days as $day => $row) {
            $isClosed = $row['is_closed'];
            $open = $row['open_time'];
            $close = $row['close_time'];

            if (! $isClosed && ($open === '' || $close === '' || $open >= $close)) {
                Notification::make()
                    ->title("Invalid hours for {$row['label']}")
                    ->body('Close time must be after open time.')
                    ->danger()
                    ->send();

                return;
            }
        }

        DB::transaction(function () use ($shop): void {
            foreach ($this->days as $row) {
                $isClosed = (bool) $row['is_closed'];
                $shop->hours()->updateOrCreate(
                    ['day_of_week' => (int) $row['day_of_week']],
                    [
                        'is_closed' => $isClosed,
                        'open_time' => $isClosed ? null : $row['open_time'],
                        'close_time' => $isClosed ? null : $row['close_time'],
                    ],
                );
            }
        });

        Notification::make()->title('Weekly hours saved')->success()->send();
    }

    private function getShop(): Shop
    {
        /** @var User $user */
        $user = Auth::user();

        return $user->ownedShop()->firstOrFail();
    }
}
