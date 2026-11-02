<?php

namespace App\Filament\Resources\QuickReplies\Schemas;

use App\Models\QuickReply;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class QuickReplyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('key')
                    ->required()
                    ->alphaDash()
                    ->maxLength(64)
                    ->unique(ignoreRecord: true)
                    ->helperText('Stable id, e.g. on_my_way. Do not change once in use.'),
                Section::make('Text')
                    ->description('One-tap reply shown to the assistant and the employee in their language (decision #8).')
                    ->columns(3)
                    ->schema([
                        TextInput::make('text.en')->label('English')->required()->maxLength(120),
                        TextInput::make('text.bn')->label('বাংলা (Bengali)')->required()->maxLength(120),
                        TextInput::make('text.hi')->label('हिन्दी (Hindi)')->required()->maxLength(120),
                    ]),
                TextInput::make('sort_order')
                    ->label('Order')
                    ->numeric()
                    ->minValue(0)
                    ->default(fn (): int => (int) QuickReply::query()->max('sort_order') + 1),
                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
            ]);
    }
}
