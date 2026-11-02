<?php

namespace App\Filament\Resources\EmployeeLocations;

use App\Filament\Resources\EmployeeLocations\Pages\CreateEmployeeLocation;
use App\Filament\Resources\EmployeeLocations\Pages\EditEmployeeLocation;
use App\Filament\Resources\EmployeeLocations\Pages\ListEmployeeLocations;
use App\Filament\Resources\EmployeeLocations\Schemas\EmployeeLocationForm;
use App\Filament\Resources\EmployeeLocations\Tables\EmployeeLocationsTable;
use App\Models\EmployeeLocation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Floor + room / desk employees sit at (FR-07); requests are delivered here.
 */
class EmployeeLocationResource extends Resource
{
    protected static ?string $model = EmployeeLocation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'location';

    protected static ?string $pluralModelLabel = 'Locations';

    public static function form(Schema $schema): Schema
    {
        return EmployeeLocationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmployeeLocationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployeeLocations::route('/'),
            'create' => CreateEmployeeLocation::route('/create'),
            'edit' => EditEmployeeLocation::route('/{record}/edit'),
        ];
    }
}
