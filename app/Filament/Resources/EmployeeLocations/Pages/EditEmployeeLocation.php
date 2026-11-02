<?php

namespace App\Filament\Resources\EmployeeLocations\Pages;

use App\Filament\Resources\EmployeeLocations\EmployeeLocationResource;
use Filament\Resources\Pages\EditRecord;

/**
 * No delete: records are deactivated so past requests keep their data.
 */
class EditEmployeeLocation extends EditRecord
{
    protected static string $resource = EmployeeLocationResource::class;
}
