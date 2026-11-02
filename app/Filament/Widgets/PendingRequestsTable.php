<?php

namespace App\Filament\Widgets;

use App\Enums\RequestStatus;
use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Models\ServiceRequest;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Requests still waiting for the assistant, oldest first.
 */
class PendingRequestsTable extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Waiting for the Office Assistant';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => ServiceRequest::query()->with(['category', 'assistant'])->where('status', RequestStatus::Pending)->oldest('created_at'))
            ->columns([
                TextColumn::make('request_number')->label('Request')->weight('bold'),
                TextColumn::make('employee')->state(fn (ServiceRequest $record): string => $record->employee_snapshot['name']),
                TextColumn::make('category.name.en')->label('Category'),
                TextColumn::make('created_at')->label('Waiting')->since(),
                TextColumn::make('assistant.name')->label('Assistant'),
            ])
            ->recordActions([
                Action::make('open')->url(fn (ServiceRequest $record): string => ServiceRequestResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('Nothing waiting')
            ->paginated([5])
            ->poll('15s');
    }
}
