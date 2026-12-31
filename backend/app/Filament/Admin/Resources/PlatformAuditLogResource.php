<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PlatformAuditLogResource\Pages;
use App\Models\PlatformAuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PlatformAuditLogResource extends Resource
{
    protected static ?string $model = PlatformAuditLog::class;

    protected static ?string $navigationLabel = 'Audit Logs';

    protected static string|UnitEnum|null $navigationGroup = 'Finance & Audit';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 4;

    /**
     * @return Builder<PlatformAuditLog>
     */
    public static function getEloquentQuery(): Builder
    {
        return PlatformAuditLog::query()->with(['admin']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('M j, Y H:i')->sortable(),
                TextColumn::make('admin.email')->label('Admin')->placeholder('System'),
                TextColumn::make('action')->badge()->color('warning'),
                TextColumn::make('subject_type')->label('Target'),
                TextColumn::make('subject_id')->label('ID'),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPlatformAuditLogs::route('/'),
        ];
    }
}
