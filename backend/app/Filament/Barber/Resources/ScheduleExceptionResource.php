<?php

namespace App\Filament\Barber\Resources;

use App\Filament\Barber\Resources\ScheduleExceptionResource\Pages;
use App\Models\ScheduleException;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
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

        return $user !== null && $user->isShopOwner() && $user->ownedShop()->exists();
    }

    /**
     * @return Builder<ScheduleException>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = ScheduleException::query()->with(['chair']);
        /** @var User|null $user */
        $user = Auth::user();
        $shop = $user?->ownedShop()->first();

        return $shop !== null
            ? $query->where('shop_id', $shop->id)
            : $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('chair_id')
                ->label('Chair (leave blank for whole shop)')
                ->nullable()
                ->options(function (): array {
                    /** @var User|null $user */
                    $user = Auth::user();
                    $shop = $user?->ownedShop()->first();

                    return $shop !== null
                        ? $shop->chairs()->pluck('display_name', 'id')->all()
                        : [];
                }),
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
                TextColumn::make('starts_at')->dateTime('M j, Y g:i A T')->sortable(),
                TextColumn::make('ends_at')->dateTime('M j, Y g:i A T'),
                IconColumn::make('is_closed')->boolean(),
                TextColumn::make('reason')->placeholder('—'),
            ])
            ->defaultSort('starts_at', 'desc')
            ->recordActions([
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListScheduleExceptions::route('/'),
            'create' => Pages\CreateScheduleException::route('/create'),
        ];
    }
}
