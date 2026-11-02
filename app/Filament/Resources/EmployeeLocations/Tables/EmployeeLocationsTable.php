<?php

namespace App\Filament\Resources\EmployeeLocations\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class EmployeeLocationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('floor')->sortable()->searchable(),
                TextColumn::make('room')->label('Room / desk')->sortable()->searchable(),
                TextColumn::make('users_count')->counts('users')->label('Employees')->sortable(),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->defaultSort('floor')
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
