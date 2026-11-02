<?php

namespace App\Filament\Resources\ServiceRequests\Tables;

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ServiceRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['category', 'assistant']))
            ->columns([
                TextColumn::make('request_number')->label('Request')->searchable()->sortable()->weight('bold'),
                TextColumn::make('created_at')->label('Sent')->dateTime('d M, h:i A')->sortable()
                    ->description(fn (ServiceRequest $record): string => $record->created_at->diffForHumans()),
                TextColumn::make('employee')
                    ->state(fn (ServiceRequest $record): string => $record->employee_snapshot['name'])
                    ->description(fn (ServiceRequest $record): string => "Floor {$record->employee_snapshot['floor']}, {$record->employee_snapshot['room']}")
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('employee_snapshot->name', 'like', "%{$search}%")),
                TextColumn::make('category.name.en')->label('Category'),
                TextColumn::make('extras')
                    ->label('Qty / guests')
                    ->state(fn (ServiceRequest $record): string => self::extras($record))
                    ->toggleable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('assistant.name')->label('Assistant')->toggleable(),
                TextColumn::make('acceptance')
                    ->label('Accepted in')
                    ->state(fn (ServiceRequest $record): ?string => $record->accepted_at ? $record->created_at->diffForHumans($record->accepted_at, true) : null)
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options(RequestStatus::class)->multiple(),
                SelectFilter::make('category_id')->label('Category')
                    ->relationship('category', 'icon_key')
                    ->getOptionLabelFromRecordUsing(fn ($record): string => $record->name['en'] ?? $record->icon_key),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->poll('15s');
    }

    private static function extras(ServiceRequest $record): string
    {
        $parts = array_filter([
            $record->quantity ? "Qty {$record->quantity}" : null,
            $record->guest_count ? "{$record->guest_count} guests" : null,
        ]);

        return $parts === [] ? '—' : implode(' · ', $parts);
    }
}
