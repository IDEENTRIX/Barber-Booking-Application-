<?php

namespace App\Filament\Barber\Resources;

use App\Enums\ExceptionType;
use App\Filament\Barber\Resources\ScheduleExceptionResource\Pages;
use App\Models\ScheduleException;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ScheduleExceptionResource extends Resource
{
    protected static ?string $model = ScheduleException::class;

    protected static ?string $navigationLabel = 'Time Off & Holidays';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    protected static ?int $navigationSort = 7;

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user === null) {
            return false;
        }

        if ($user->isShopOwner()) {
            return $user->ownedShop()->exists();
        }

        return $user->isBarber() && $user->assignedChairs()->exists();
    }

    /**
     * @return Builder<ScheduleException>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = ScheduleException::query()->with(['chair']);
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

    public static function form(Schema $schema): Schema
    {
        /** @var User|null $user */
        $user = Auth::user();
        $isOwner = $user !== null && $user->isShopOwner();

        return $schema->components([
            Select::make('chair_id')
                ->label($isOwner ? 'Chair (leave blank for whole shop)' : 'Chair')
                ->nullable($isOwner)
                ->required(! $isOwner)
                ->options(function () use ($isOwner): array {
                    /** @var User|null $currentUser */
                    $currentUser = Auth::user();
                    if ($currentUser === null) {
                        return [];
                    }

                    if ($isOwner) {
                        $shop = $currentUser->ownedShop()->first();

                        return $shop !== null
                            ? $shop->chairs()->pluck('display_name', 'id')->all()
                            : [];
                    }

                    return $currentUser->assignedChairs()->pluck('display_name', 'id')->all();
                }),
            Select::make('exception_type')
                ->label('Type')
                ->required()
                ->default(ExceptionType::Blocked->value)
                ->options(
                    collect(ExceptionType::cases())
                        ->mapWithKeys(fn (ExceptionType $t): array => [$t->value => $t->label()])
                        ->all()
                ),
            DateTimePicker::make('starts_at')->label('Starts (UTC)')->required(),
            DateTimePicker::make('ends_at')->label('Ends (UTC)')->required()->after('starts_at'),
            Toggle::make('is_closed')->default(true),
            TextInput::make('reason')->maxLength(200),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('chair.display_name')->label('Chair')->placeholder('Whole shop'),
                TextColumn::make('exception_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (ExceptionType $state): string => $state->label()),
                TextColumn::make('starts_at')->dateTime('M j, Y g:i A T')->sortable(),
                TextColumn::make('ends_at')->dateTime('M j, Y g:i A T'),
                IconColumn::make('is_closed')->boolean(),
                TextColumn::make('reason')->placeholder('—'),
            ])
            ->defaultSort('starts_at', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListScheduleExceptions::route('/'),
            'create' => Pages\CreateScheduleException::route('/create'),
            'edit' => Pages\EditScheduleException::route('/{record}/edit'),
        ];
    }
}
