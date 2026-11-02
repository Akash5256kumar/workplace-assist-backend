<?php

namespace App\Filament\Resources\OfficeAssistants;

use App\Enums\UserRole;
use App\Filament\Resources\OfficeAssistants\Pages\CreateOfficeAssistant;
use App\Filament\Resources\OfficeAssistants\Pages\EditOfficeAssistant;
use App\Filament\Resources\OfficeAssistants\Pages\ListOfficeAssistants;
use App\Filament\Resources\OfficeAssistants\Schemas\OfficeAssistantForm;
use App\Filament\Resources\OfficeAssistants\Tables\OfficeAssistantsTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Office Assistant accounts (FR-28). Exactly one is designated and receives
 * every request; Admin can switch it (decision #2).
 */
class OfficeAssistantResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'office-assistants';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static string|UnitEnum|null $navigationGroup = 'People';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'office assistant';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('role', UserRole::OfficeAssistant);
    }

    public static function form(Schema $schema): Schema
    {
        return OfficeAssistantForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OfficeAssistantsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOfficeAssistants::route('/'),
            'create' => CreateOfficeAssistant::route('/create'),
            'edit' => EditOfficeAssistant::route('/{record}/edit'),
        ];
    }
}
