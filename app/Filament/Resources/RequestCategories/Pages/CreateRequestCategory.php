<?php

namespace App\Filament\Resources\RequestCategories\Pages;

use App\Filament\Resources\RequestCategories\RequestCategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRequestCategory extends CreateRecord
{
    protected static string $resource = RequestCategoryResource::class;
}
