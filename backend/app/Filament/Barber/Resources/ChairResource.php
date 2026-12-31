<?php

namespace App\Filament\Barber\Resources;

use App\Filament\Barber\Resources\ChairResource\Pages;
use App\Models\Chair;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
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

class ChairResource extends Resource
{
    protected static ?string $model = Chair::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->isShopOwner() && $user->ownedShop()->exists();
    }

    /**
     * @return Builder<Chair>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = Chair::query();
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
            TextInput::make('display_name')->required()->maxLength(120),
            Toggle::make('is_active')->default(true),
            TextInput::make('sort_order')->numeric()->default(0)->minValue(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('display_name')->searchable()->sortable(),
                TextColumn::make('barber.name')->label('Assigned Barber')->placeholder('Unassigned'),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('sort_order')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListChairs::route('/'),
            'create' => Pages\CreateChair::route('/create'),
            'edit' => Pages\EditChair::route('/{record}/edit'),
        ];
    }
}
