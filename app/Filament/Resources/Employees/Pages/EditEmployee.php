<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Resources\Pages\EditRecord;

/**
 * No delete: deactivate instead, so request history keeps the employee.
 */
class EditEmployee extends EditRecord
{
    protected static string $resource = EmployeeResource::class;
}
