<?php

namespace App\Filament\Resources\RequestCategories\Pages;

use App\Filament\Resources\RequestCategories\RequestCategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRequestCategories extends ListRecords
{
    protected static string $resource = RequestCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
