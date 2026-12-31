<?php

namespace App\Filament\Barber\Resources;

use App\Filament\Barber\Resources\ShopPhotoResource\Pages;
use App\Models\ShopPhoto;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ShopPhotoResource extends Resource
{
    protected static ?string $model = ShopPhoto::class;

    protected static ?string $navigationLabel = 'Shop Photos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?int $navigationSort = 8;

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->isShopOwner() && $user->ownedShop()->exists();
    }

    /**
     * @return Builder<ShopPhoto>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = ShopPhoto::query();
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
            FileUpload::make('path')
                ->label('Photo')
                ->image()
                ->maxSize(5120)
                ->disk(fn (): string => (string) config('barberflow.photos_disk', 'public'))
                ->directory(function (): string {
                    /** @var User|null $user */
                    $user = Auth::user();
                    $shopId = $user?->ownedShop()->value('id') ?? 'draft';

                    return "shops/{$shopId}";
                })
                ->required(),
            TextInput::make('alt_text')->label('Alt text (accessibility)')->maxLength(200),
            Toggle::make('is_cover')->default(false),
            TextInput::make('sort_order')->numeric()->default(0)->minValue(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('path')
                    ->label('Preview')
                    ->disk(fn (ShopPhoto $record): string => $record->disk),
                TextColumn::make('alt_text')->placeholder('—'),
                IconColumn::make('is_cover')->boolean(),
                TextColumn::make('sort_order')->sortable(),
            ])
            ->recordActions([
                DeleteAction::make()->before(function (ShopPhoto $record): void {
                    Storage::disk($record->disk)->delete($record->path);
                }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShopPhotos::route('/'),
            'create' => Pages\CreateShopPhoto::route('/create'),
        ];
    }
}
