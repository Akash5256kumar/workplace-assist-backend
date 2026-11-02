<?php

namespace App\Filament\Resources\QuickReplies\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class QuickRepliesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('text.en')->label('English')->searchable(query: fn ($query, string $search) => $query->where('text->en', 'like', "%{$search}%")),
                TextColumn::make('text.bn')->label('বাংলা'),
                TextColumn::make('text.hi')->label('हिन्दी'),
                TextColumn::make('key')->toggleable(isToggledHiddenByDefault: true),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
