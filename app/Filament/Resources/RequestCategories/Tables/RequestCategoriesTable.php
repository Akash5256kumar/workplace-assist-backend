<?php

namespace App\Filament\Resources\RequestCategories\Tables;

use App\Support\CategoryIcons;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class RequestCategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name.en')->label('English')->searchable(query: fn ($query, string $search) => $query->where('name->en', 'like', "%{$search}%")),
                TextColumn::make('name.bn')->label('বাংলা'),
                TextColumn::make('name.hi')->label('हिन्दी'),
                TextColumn::make('icon_key')->label('Icon')->formatStateUsing(fn (string $state): string => CategoryIcons::OPTIONS[$state] ?? $state),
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
