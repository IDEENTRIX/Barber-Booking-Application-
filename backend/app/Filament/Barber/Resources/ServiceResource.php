<?php

namespace App\Filament\Barber\Resources;

use App\Filament\Barber\Resources\ServiceResource\Pages;
use App\Models\Service;
use App\Models\User;
use App\Support\MoneyFormatter;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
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

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScissors;

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->isShopOwner() && $user->ownedShop()->exists();
    }

    /**
     * @return Builder<Service>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = Service::query();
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
            TextInput::make('name')->required()->maxLength(140),
            Textarea::make('description')->maxLength(1000)->columnSpanFull(),
            TextInput::make('duration_minutes')->numeric()->required()->minValue(5)->maxValue(480),
            TextInput::make('price_minor')->label('Price (minor units, e.g. cents)')->numeric()->required()->minValue(0),
            TextInput::make('deposit_minor')->label('Deposit (minor units, e.g. cents)')->numeric()->required()->minValue(0)->lte('price_minor'),
            Toggle::make('is_active')->default(true),
            TextInput::make('sort_order')->numeric()->default(0)->minValue(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('duration_minutes')->label('Minutes')->sortable(),
                TextColumn::make('price_minor')
                    ->label('Price')
                    ->formatStateUsing(fn (Service $record): string => MoneyFormatter::format($record->price_minor, $record->currency_code)),
                TextColumn::make('deposit_minor')
                    ->label('Deposit')
                    ->formatStateUsing(fn (Service $record): string => MoneyFormatter::format($record->deposit_minor, $record->currency_code)),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListServices::route('/'),
            'create' => Pages\CreateService::route('/create'),
            'edit' => Pages\EditService::route('/{record}/edit'),
        ];
    }
}
