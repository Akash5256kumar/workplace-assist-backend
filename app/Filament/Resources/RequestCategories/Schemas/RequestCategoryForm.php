<?php

namespace App\Filament\Resources\RequestCategories\Schemas;

use App\Models\RequestCategory;
use App\Support\CategoryIcons;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RequestCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Name')
                    ->description('Shown in each user\'s app language (decision #9).')
                    ->columns(3)
                    ->schema([
                        TextInput::make('name.en')->label('English')->required()->maxLength(60),
                        TextInput::make('name.bn')->label('বাংলা (Bengali)')->required()->maxLength(60),
                        TextInput::make('name.hi')->label('हिन्दी (Hindi)')->required()->maxLength(60),
                    ]),
                Select::make('icon_key')
                    ->label('Icon')
                    ->options(CategoryIcons::OPTIONS)
                    ->required(),
                TextInput::make('sort_order')
                    ->label('Order')
                    ->numeric()
                    ->minValue(0)
                    ->default(fn (): int => (int) RequestCategory::query()->max('sort_order') + 1),
                Toggle::make('is_active')
                    ->label('Active')
                    ->helperText('Inactive categories disappear from the employee app.')
                    ->default(true),
            ]);
    }
}
