<?php

namespace App\Filament\Resources\OfficeAssistants\Pages;

use App\Filament\Resources\OfficeAssistants\OfficeAssistantResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOfficeAssistants extends ListRecords
{
    protected static string $resource = OfficeAssistantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
