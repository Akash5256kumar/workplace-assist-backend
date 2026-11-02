<?php

namespace App\Filament\Resources\EmployeeLocations\Pages;

use App\Filament\Resources\EmployeeLocations\EmployeeLocationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployeeLocation extends CreateRecord
{
    protected static string $resource = EmployeeLocationResource::class;
}
