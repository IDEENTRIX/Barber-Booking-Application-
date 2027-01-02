<?php

namespace App\Filament\Barber\Resources;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\TransferStatus;
use App\Exceptions\InvalidBookingTransitionException;
use App\Exceptions\NoShowGracePeriodException;
use App\Exceptions\SlotUnavailableException;
use App\Filament\Barber\Resources\BookingResource\Pages;
use App\Jobs\IssueDepositRefundJob;
use App\Jobs\IssueDepositTransferJob;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\StripeTransfer;
use App\Models\User;
use App\Services\BookingNotificationService;
use App\Services\BookingService;
use App\Services\BookingStateMachine;
use App\Services\DepositService;
use App\Support\MoneyFormatter;
use BackedEnum;
use Carbon\CarbonImmutable;
use DateTimeZone;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 1;

    /**
     * @return Builder<Booking>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = Booking::query()->with(['chair', 'service', 'shop', 'transfers']);
        /** @var User|null $user */
        $user = Auth::user();

        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isShopOwner()) {
            $shop = $user->ownedShop()->first();

            return $shop !== null
                ? $query->where('shop_id', $shop->id)
                : $query->whereRaw('1 = 0');
        }

        $chairIds = $user->assignedChairs()->pluck('id');

        return $query->whereIn('chair_id', $chairIds);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking_ref')->label('Ref')->searchable()->sortable(),
                TextColumn::make('source')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (string $state): string => $state === 'manual' ? 'warning' : 'gray'),
                TextColumn::make('chair.display_name')->label('Chair')->sortable(),
                TextColumn::make('service_name_snapshot')->label('Service'),
                TextColumn::make('client_name_snapshot')->label('Client')->searchable(),
                TextColumn::make('starts_at')
                    ->label('When (Shop Local)')
                    ->formatStateUsing(fn (Booking $record): string => $record->starts_at
                        ->setTimezone(new DateTimeZone($record->shop_timezone_snapshot))
                        ->format('M j, Y g:i A'))
                    ->description(fn (Booking $record): ?string => $record->buffer_minutes_snapshot > 0
                        ? 'Blocked until '.$record->blocked_ends_at->setTimezone(new DateTimeZone($record->shop_timezone_snapshot))->format('g:i A')." (+{$record->buffer_minutes_snapshot}m clean-up)"
                        : null)
                    ->sortable(),
                TextColumn::make('deposit_minor_snapshot')
                    ->label('Deposit')
                    ->formatStateUsing(fn (Booking $record): string => MoneyFormatter::format($record->deposit_minor_snapshot, $record->currency_code)),
                TextColumn::make('status')->badge(),
                TextColumn::make('deposit_status')->label('Deposit Status')->badge(),
                TextColumn::make('reschedule_count')->label('Moves')->numeric()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(
                    collect(BookingStatus::cases())->mapWithKeys(fn (BookingStatus $s): array => [$s->value => $s->value])->all()
                ),
            ])
            ->defaultSort('starts_at', 'desc')
            ->recordActions([
                Action::make('confirm')
                    ->label('Confirm')
                    ->color('info')
                    ->visible(fn (Booking $record): bool => $record->status === BookingStatus::Booked)
                    ->action(function (Booking $record): void {
                        /** @var User $actor */
                        $actor = Auth::user();
                        app(BookingStateMachine::class)->transition($record, BookingStatus::Confirmed, $actor->role->value, $actor);
                        Notification::make()->title('Booking confirmed')->success()->send();
                    }),
                Action::make('complete')
                    ->label('Complete')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Booking $record): bool => in_array($record->status, [BookingStatus::Booked, BookingStatus::Confirmed], true))
                    ->action(function (Booking $record): void {
                        /** @var User $actor */
                        $actor = Auth::user();
                        app(BookingStateMachine::class)->transition($record, BookingStatus::Completed, $actor->role->value, $actor);
                        if ($record->deposit_minor_snapshot > 0) {
                            IssueDepositTransferJob::dispatch($record->id, 'completed')->afterCommit();
                        }
                        Notification::make()->title('Marked completed; deposit transfer queued')->success()->send();
                    }),
                Action::make('no_show')
                    ->label('No-Show')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Booking $record): bool => in_array($record->status, [BookingStatus::Booked, BookingStatus::Confirmed], true))
                    ->action(function (Booking $record): void {
                        /** @var User $actor */
                        $actor = Auth::user();

                        try {
                            $updated = app(BookingService::class)->markNoShow($record, $actor);
                        } catch (NoShowGracePeriodException|InvalidBookingTransitionException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();

                            return;
                        }

                        if ($updated->deposit_minor_snapshot > 0 && $updated->deposit_status === DepositStatus::Paid) {
                            app(DepositService::class)->scheduleNoShowTransfer($updated);
                            IssueDepositTransferJob::dispatch($updated->id, 'no_show')
                                ->delay($updated->no_show_transfer_due_at ?? now('UTC')->addHours(24))
                                ->afterCommit();
                        }

                        app(BookingNotificationService::class)->scheduleBookingNoShow($updated);
                        Notification::make()
                            ->title('Marked no-show; deposit transfer held 24h for review')
                            ->warning()
                            ->send();
                    }),
                Action::make('undo_no_show')
                    ->label('Undo No-Show')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(function (Booking $record): bool {
                        if ($record->status !== BookingStatus::NoShow) {
                            return false;
                        }

                        return ! $record->transfers->contains(fn (StripeTransfer $t): bool => $t->reason === 'no_show' && in_array($t->status, [TransferStatus::Succeeded, TransferStatus::Reversed], true));
                    })
                    ->schema([
                        TextInput::make('reason')->label('Reason')->maxLength(255),
                    ])
                    ->action(function (Booking $record, array $data): void {
                        /** @var User $actor */
                        $actor = Auth::user();
                        $reason = isset($data['reason']) ? (string) $data['reason'] : null;

                        try {
                            $updated = app(BookingService::class)->undoNoShow($record, $actor, $reason);
                        } catch (InvalidBookingTransitionException|SlotUnavailableException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();

                            return;
                        }

                        app(DepositService::class)->recordNoShowReversedLedger($updated, $actor->id, $actor->role->value, $reason);
                        app(BookingNotificationService::class)->scheduleNoShowReversed($updated);
                        Notification::make()->title('No-show reversed; pending transfer cancelled')->success()->send();
                    }),
                Action::make('reschedule')
                    ->label('Reschedule')
                    ->color('gray')
                    ->visible(fn (Booking $record): bool => in_array($record->status, [BookingStatus::Booked, BookingStatus::Confirmed], true))
                    ->schema(fn (Booking $record): array => [
                        Select::make('chair_id')
                            ->label('Chair')
                            ->required()
                            ->default($record->chair_id)
                            ->options(fn (): array => Chair::query()
                                ->where('shop_id', $record->shop_id)
                                ->where('is_active', true)
                                ->pluck('display_name', 'id')
                                ->all()),
                        DateTimePicker::make('starts_at')
                            ->label('New Start (UTC)')
                            ->required()
                            ->default($record->starts_at->utc()),
                        TextInput::make('reason')->label('Reason')->maxLength(255),
                    ])
                    ->action(function (Booking $record, array $data): void {
                        /** @var User $actor */
                        $actor = Auth::user();
                        $chair = Chair::query()
                            ->where('shop_id', $record->shop_id)
                            ->where('is_active', true)
                            ->findOrFail((int) $data['chair_id']);
                        $newStart = CarbonImmutable::parse((string) $data['starts_at'])->utc();
                        $reason = isset($data['reason']) ? (string) $data['reason'] : null;

                        try {
                            $updated = app(BookingService::class)->reschedule(
                                $record,
                                $chair,
                                $newStart,
                                $actor,
                                enforceCutoff: false,
                                reason: $reason,
                            );
                        } catch (SlotUnavailableException|InvalidBookingTransitionException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();

                            return;
                        }

                        app(BookingNotificationService::class)->scheduleBookingRescheduled($updated);
                        Notification::make()->title('Booking rescheduled; deposit carried over and notifications queued')->success()->send();
                    }),
                Action::make('cancel')
                    ->label('Cancel')
                    ->color('danger')
                    ->schema([
                        TextInput::make('reason')->label('Cancellation reason')->maxLength(255),
                    ])
                    ->visible(fn (Booking $record): bool => in_array($record->status, [BookingStatus::PendingPayment, BookingStatus::Booked, BookingStatus::Confirmed], true))
                    ->action(function (Booking $record, array $data): void {
                        /** @var User $actor */
                        $actor = Auth::user();
                        $reason = isset($data['reason']) ? (string) $data['reason'] : null;
                        $wasPaid = $record->deposit_minor_snapshot > 0 && $record->deposit_status === DepositStatus::Paid;

                        app(BookingStateMachine::class)->transition($record, BookingStatus::Cancelled, $actor->role->value, $actor, $reason);

                        if ($wasPaid) {
                            $record->deposit_status = DepositStatus::RefundPending;
                            $record->save();
                            IssueDepositRefundJob::dispatch($record->id, 'barber_cancel')->afterCommit();
                        }

                        app(BookingNotificationService::class)->scheduleBookingCancelled($record);
                        Notification::make()
                            ->title($wasPaid ? 'Booking cancelled; full refund queued' : 'Booking cancelled')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookings::route('/'),
        ];
    }
}
