<?php

namespace App\Filament\Resources\Departments\Pages;

use App\Filament\Resources\Departments\DepartmentResource;
use Filament\Resources\Pages\EditRecord;

/**
 * No delete: records are deactivated so past requests keep their data.
 */
class EditDepartment extends EditRecord
{
    protected static string $resource = DepartmentResource::class;
}
