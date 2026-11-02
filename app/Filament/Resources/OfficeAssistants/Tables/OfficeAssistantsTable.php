<?php

namespace App\Filament\Resources\OfficeAssistants\Tables;

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\AssistantDirectory;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class OfficeAssistantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('assistantSetting'))
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('phone')->searchable(),
                IconColumn::make('assistantSetting.is_designated')
                    ->label('Designated')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedCheckBadge)
                    ->falseIcon(Heroicon::OutlinedMinus),
                TextColumn::make('assistantSetting.availability')->label('Availability')->badge(),
                TextColumn::make('working_hours')
                    ->label('Shift')
                    ->state(fn (User $record): string => self::shift($record))
                    ->toggleable(),
                TextColumn::make('preferred_language')->label('Language')->badge()->toggleable(),
                ToggleColumn::make('is_active')
                    ->label('Active')
                    ->disabled(fn (User $record): bool => (bool) $record->assistantSetting?->is_designated),
            ])
            ->defaultSort('name')
            ->recordActions([
                self::designateAction(),
                EditAction::make(),
            ]);
    }

    /**
     * Decision #2: hand the whole office (and its pending queue) to this assistant.
     */
    public static function designateAction(): Action
    {
        return Action::make('designate')
            ->label('Make designated')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->color('primary')
            ->visible(fn (User $record): bool => $record->is_active && ! $record->assistantSetting?->is_designated)
            ->requiresConfirmation()
            ->modalHeading(fn (User $record): string => "Make {$record->name} the Office Assistant?")
            ->modalDescription(fn (User $record): string => sprintf(
                'All new requests will go to %s. %d pending request(s) will move to them now and ring on their phone.',
                $record->name,
                ServiceRequest::query()->where('status', RequestStatus::Pending)->where('assistant_id', '!=', $record->id)->count(),
            ))
            ->action(function (User $record): void {
                $moved = app(AssistantDirectory::class)->designate($record);
                Notification::make()
                    ->title("{$record->name} is now the Office Assistant")
                    ->body("{$moved} pending request(s) moved.")
                    ->success()
                    ->send();
            });
    }

    private static function shift(User $record): string
    {
        $hours = $record->assistantSetting?->working_hours ?? [];
        $start = $hours['start'] ?? null;
        $end = $hours['end'] ?? null;

        return $start && $end ? substr($start, 0, 5).' – '.substr($end, 0, 5) : 'Not set';
    }
}
