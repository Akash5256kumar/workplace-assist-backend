<?php

namespace App\Filament\Resources\EmployeeLocations\Pages;

use App\Filament\Resources\EmployeeLocations\EmployeeLocationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEmployeeLocations extends ListRecords
{
    protected static string $resource = EmployeeLocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
