<?php

namespace App\Filament\Resources\QuickReplies;

use App\Filament\Resources\QuickReplies\Pages\CreateQuickReply;
use App\Filament\Resources\QuickReplies\Pages\EditQuickReply;
use App\Filament\Resources\QuickReplies\Pages\ListQuickReplies;
use App\Filament\Resources\QuickReplies\Schemas\QuickReplyForm;
use App\Filament\Resources\QuickReplies\Tables\QuickRepliesTable;
use App\Models\QuickReply;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Preset assistant replies in three languages (decision #8).
 */
class QuickReplyResource extends Resource
{
    protected static ?string $model = QuickReply::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'quick reply';

    protected static ?string $pluralModelLabel = 'Quick replies';

    public static function form(Schema $schema): Schema
    {
        return QuickReplyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return QuickRepliesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuickReplies::route('/'),
            'create' => CreateQuickReply::route('/create'),
            'edit' => EditQuickReply::route('/{record}/edit'),
        ];
    }
}
