<?php

namespace App\Filament\Resources\ServiceRequests\Schemas;

use App\Models\RequestMessage;
use App\Models\RequestStatusLog;
use App\Models\ServiceRequest;
use App\Services\AudioStorage;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Everything about one request (FR-30): details, employee snapshot, the
 * Hinglish announcement, messages with audio / translation, activity log.
 */
class ServiceRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Grid::make(1)->columnSpan(2)->schema([
                    self::details(),
                    self::announcement(),
                    self::messages(),
                ]),
                Grid::make(1)->columnSpan(1)->schema([
                    self::employee(),
                    self::activity(),
                ]),
            ]);
    }

    private static function details(): Section
    {
        return Section::make('Request')
            ->columns(3)
            ->schema([
                TextEntry::make('request_number')->label('Number')->weight('bold'),
                TextEntry::make('status')->badge(),
                TextEntry::make('category.name.en')->label('Category'),
                TextEntry::make('quantity')->label('Item quantity')->placeholder('Not set'),
                TextEntry::make('guest_count')->label('Guests')->placeholder('Not set'),
                TextEntry::make('assistant.name')->label('Office Assistant'),
                TextEntry::make('additional_note')->label('Instructions')->placeholder('No instructions')->columnSpanFull(),
                TextEntry::make('instructions_translation')
                    ->label(fn (ServiceRequest $record): string => 'Instructions translation ('.strtoupper((string) $record->instructions_translation_language).')')
                    ->visible(fn (ServiceRequest $record): bool => filled($record->instructions_translation) && $record->instructions_translation !== $record->additional_note)
                    ->columnSpanFull(),
                TextEntry::make('created_at')->label('Sent')->dateTime('d M Y, h:i A'),
                TextEntry::make('accepted_at')->label('Accepted')->dateTime('d M Y, h:i A')->placeholder('—'),
                TextEntry::make('closed')
                    ->label('Closed')
                    ->state(fn (ServiceRequest $record) => $record->completed_at ?? $record->declined_at ?? $record->cancelled_at)
                    ->dateTime('d M Y, h:i A')
                    ->placeholder('—'),
                TextEntry::make('decline_reason')->label('Decline reason')->visible(fn (ServiceRequest $record): bool => $record->decline_reason !== null),
                TextEntry::make('decline_note')->label('Decline note')->visible(fn (ServiceRequest $record): bool => filled($record->decline_note))->columnSpan(2),
            ]);
    }

    private static function announcement(): Section
    {
        return Section::make('Hinglish announcement')
            ->description('Generated automatically for the Office Assistant (FR-21).')
            ->collapsible()
            ->schema([
                TextEntry::make('audio.processing_status')->label('Status')->badge(),
                ViewEntry::make('announcement_audio')
                    ->label('Audio')
                    ->view('filament.infolists.audio-player')
                    ->state(fn (ServiceRequest $record): ?string => app(AudioStorage::class)->url($record->audio?->audio_path)),
                TextEntry::make('audio.script_text')->label('Script'),
            ]);
    }

    private static function messages(): Section
    {
        return Section::make('Messages')
            ->collapsible()
            ->schema([
                RepeatableEntry::make('messages')
                    ->hiddenLabel()
                    ->placeholder('No messages')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('sender.name')
                            ->label('From')
                            ->formatStateUsing(fn (string $state, RequestMessage $record): string => "{$state} ({$record->sender_role->getLabel()})"),
                        TextEntry::make('created_at')->label('At')->dateTime('d M, h:i A'),
                        TextEntry::make('kind')->badge(),
                        TextEntry::make('processing_status')->label('Processing')->badge(),
                        TextEntry::make('content')
                            ->label('Message')
                            ->state(fn (RequestMessage $record): ?string => $record->text ?? ($record->quick_reply_text['en'] ?? null))
                            ->placeholder('Voice message')
                            ->columnSpanFull(),
                        ViewEntry::make('message_audio')
                            ->label('Audio')
                            ->view('filament.infolists.audio-player')
                            ->state(fn (RequestMessage $record): ?string => app(AudioStorage::class)->url($record->audio_path))
                            ->visible(fn (RequestMessage $record): bool => $record->audio_path !== null)
                            ->columnSpanFull(),
                        TextEntry::make('transcription')
                            ->label(fn (RequestMessage $record): string => 'Original ('.strtoupper((string) $record->source_language).')')
                            ->visible(fn (RequestMessage $record): bool => filled($record->transcription))
                            ->columnSpanFull(),
                        TextEntry::make('translated_text')
                            ->label(fn (RequestMessage $record): string => 'Translation ('.strtoupper((string) ($record->translation_language ?? 'en')).')')
                            ->visible(fn (RequestMessage $record): bool => filled($record->translated_text))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function employee(): Section
    {
        return Section::make('Employee')
            ->description('As it was when the request was sent.')
            ->schema([
                TextEntry::make('employee_snapshot.name')->label('Name')->weight('bold'),
                TextEntry::make('employee_snapshot.employeeCode')->label('Employee ID'),
                TextEntry::make('employee_snapshot.designation')->label('Designation'),
                TextEntry::make('employee_snapshot.department')->label('Department'),
                TextEntry::make('location')
                    ->label('Location')
                    ->state(fn (ServiceRequest $record): string => "Floor {$record->employee_snapshot['floor']}, {$record->employee_snapshot['room']}"),
            ]);
    }

    private static function activity(): Section
    {
        return Section::make('Activity')
            ->schema([
                RepeatableEntry::make('statusLogs')
                    ->hiddenLabel()
                    ->schema([
                        TextEntry::make('to_status')
                            ->hiddenLabel()
                            ->badge()
                            ->formatStateUsing(fn ($state, RequestStatusLog $record): string => $record->note === 'created' ? 'Created' : $state->getLabel()),
                        TextEntry::make('summary')
                            ->hiddenLabel()
                            ->state(fn (RequestStatusLog $record): string => trim(($record->actor?->name ?? 'System').' · '.$record->created_at->format('d M, h:i A')))
                            ->size('sm')
                            ->color('gray'),
                    ]),
            ]);
    }
}
