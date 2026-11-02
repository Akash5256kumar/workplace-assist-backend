<?php

namespace App\Filament\Resources\Designations\Pages;

use App\Filament\Resources\Designations\DesignationResource;
use Filament\Resources\Pages\EditRecord;

/**
 * No delete: records are deactivated so past requests keep their data.
 */
class EditDesignation extends EditRecord
{
    protected static string $resource = DesignationResource::class;
}
