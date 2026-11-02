<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['designation', 'department', 'location']))
            ->columns([
                TextColumn::make('name')->searchable()->sortable()
                    ->description(fn (User $record): ?string => $record->designation?->name),
                TextColumn::make('employee_code')->label('ID')->searchable()->sortable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('department.name')->label('Department')->sortable(),
                TextColumn::make('location')
                    ->label('Location')
                    ->state(fn (User $record): string => $record->location ? "Floor {$record->location->floor}, {$record->location->room}" : 'Not set')
                    ->color(fn (User $record): ?string => $record->location ? null : 'danger'),
                TextColumn::make('preferred_language')->label('Language')->badge()->toggleable(),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->filters([
                SelectFilter::make('department_id')->label('Department')->relationship('department', 'name'),
                TernaryFilter::make('is_active')->label('Active'),
                TernaryFilter::make('location_id')->label('Has location')->nullable(),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
