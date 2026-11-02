<?php

namespace App\Filament\Resources\EmployeeLocations\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class EmployeeLocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('floor')
                    ->required()
                    ->maxLength(32),
                TextInput::make('room')
                    ->label('Room / desk')
                    ->required()
                    ->maxLength(120)
                    ->helperText('For example: Meeting Room 3, Desk 21'),
                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
            ]);
    }
}
