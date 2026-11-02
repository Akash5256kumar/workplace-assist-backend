<?php

namespace App\Filament\Resources\OfficeAssistants\Pages;

use App\Filament\Resources\OfficeAssistants\OfficeAssistantResource;
use App\Filament\Resources\OfficeAssistants\Tables\OfficeAssistantsTable;
use Filament\Resources\Pages\EditRecord;

class EditOfficeAssistant extends EditRecord
{
    protected static string $resource = OfficeAssistantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            OfficeAssistantsTable::designateAction(),
        ];
    }
}
