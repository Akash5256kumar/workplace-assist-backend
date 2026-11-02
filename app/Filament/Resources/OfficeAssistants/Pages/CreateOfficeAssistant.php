<?php

namespace App\Filament\Resources\OfficeAssistants\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\OfficeAssistants\OfficeAssistantResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * New assistants start as backups; use "Make designated" to switch over.
 */
class CreateOfficeAssistant extends CreateRecord
{
    protected static string $resource = OfficeAssistantResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'role' => UserRole::OfficeAssistant];
    }
}
