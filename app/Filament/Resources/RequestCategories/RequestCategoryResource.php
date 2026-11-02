<?php

namespace App\Filament\Resources\RequestCategories;

use App\Filament\Resources\RequestCategories\Pages\CreateRequestCategory;
use App\Filament\Resources\RequestCategories\Pages\EditRequestCategory;
use App\Filament\Resources\RequestCategories\Pages\ListRequestCategories;
use App\Filament\Resources\RequestCategories\Schemas\RequestCategoryForm;
use App\Filament\Resources\RequestCategories\Tables\RequestCategoriesTable;
use App\Models\RequestCategory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Request categories with names in English, Bengali and Hindi (FR-29).
 */
class RequestCategoryResource extends Resource
{
    protected static ?string $model = RequestCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'category';

    protected static ?string $pluralModelLabel = 'Categories';

    public static function form(Schema $schema): Schema
    {
        return RequestCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RequestCategoriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRequestCategories::route('/'),
            'create' => CreateRequestCategory::route('/create'),
            'edit' => EditRequestCategory::route('/{record}/edit'),
        ];
    }
}
