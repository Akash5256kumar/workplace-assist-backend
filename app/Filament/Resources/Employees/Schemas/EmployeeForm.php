<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Enums\Language;
use App\Models\EmployeeLocation;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Employee')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->required()->maxLength(120),
                        TextInput::make('employee_code')
                            ->label('Employee ID')
                            ->required()
                            ->maxLength(32)
                            ->unique(ignoreRecord: true),
                        self::phone(),
                        Select::make('preferred_language')
                            ->label('App language')
                            ->options(Language::class)
                            ->default(Language::English)
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->helperText('Inactive employees cannot sign in.')
                            ->default(true),
                    ]),
                Section::make('Role & location')
                    ->description('Shown to the Office Assistant with every request (FR-08).')
                    ->columns(2)
                    ->schema([
                        Select::make('designation_id')
                            ->label('Designation')
                            ->relationship('designation', 'name', fn ($query) => $query->where('is_active', true))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([TextInput::make('name')->required()->unique('designations', 'name')]),
                        Select::make('department_id')
                            ->label('Department')
                            ->relationship('department', 'name', fn ($query) => $query->where('is_active', true))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([TextInput::make('name')->required()->unique('departments', 'name')]),
                        Select::make('location_id')
                            ->label('Floor / room / desk')
                            ->relationship('location', 'room', fn ($query) => $query->where('is_active', true)->orderBy('floor')->orderBy('room'))
                            ->getOptionLabelFromRecordUsing(fn (EmployeeLocation $record): string => "Floor {$record->floor}, {$record->room}")
                            ->searchable(['floor', 'room'])
                            ->preload()
                            ->required()
                            ->helperText('Requests are delivered here.')
                            ->createOptionForm([
                                TextInput::make('floor')->required()->maxLength(32),
                                TextInput::make('room')->label('Room / desk')->required()->maxLength(120),
                            ])
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * 10-digit mobile number used for OTP login; unique across all users.
     */
    public static function phone(): TextInput
    {
        return TextInput::make('phone')
            ->label('Mobile number')
            ->tel()
            ->required()
            ->regex('/^\d{10}$/')
            ->validationMessages(['regex' => 'Enter a 10-digit mobile number.'])
            ->unique('users', 'phone', ignoreRecord: true);
    }
}
