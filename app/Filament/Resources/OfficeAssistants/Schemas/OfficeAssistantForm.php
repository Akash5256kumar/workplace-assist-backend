<?php

namespace App\Filament\Resources\OfficeAssistants\Schemas;

use App\Enums\AssistantAvailability;
use App\Enums\Language;
use App\Filament\Resources\Employees\Schemas\EmployeeForm;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OfficeAssistantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Assistant')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->required()->maxLength(120),
                        EmployeeForm::phone(),
                        Select::make('preferred_language')
                            ->label('App language')
                            ->options(Language::class)
                            ->default(Language::Bengali)
                            ->required()
                            ->helperText('Bengali by default (FR-19).'),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->disabled(fn ($record): bool => (bool) $record?->assistantSetting?->is_designated)
                            ->helperText('The designated assistant cannot be deactivated; designate someone else first.'),
                    ]),
                Section::make('Work')
                    ->relationship('assistantSetting')
                    ->columns(3)
                    ->schema([
                        Select::make('availability')
                            ->options(AssistantAvailability::class)
                            ->default(AssistantAvailability::OffDuty)
                            ->required()
                            ->helperText('Changing it never alters existing requests (FR-17).'),
                        TimePicker::make('working_hours.start')->label('Shift starts')->seconds(false),
                        TimePicker::make('working_hours.end')->label('Shift ends')->seconds(false),
                    ]),
            ]);
    }
}
