<?php

namespace App\Filament\Resources\RequestCategories\Pages;

use App\Filament\Resources\RequestCategories\RequestCategoryResource;
use Filament\Resources\Pages\EditRecord;

/**
 * No delete: records are deactivated so past requests keep their data.
 */
class EditRequestCategory extends EditRecord
{
    protected static string $resource = RequestCategoryResource::class;
}
