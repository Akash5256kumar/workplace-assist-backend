<?php

namespace App\Filament\Resources\QuickReplies\Pages;

use App\Filament\Resources\QuickReplies\QuickReplyResource;
use Filament\Resources\Pages\EditRecord;

/**
 * No delete: records are deactivated so past requests keep their data.
 */
class EditQuickReply extends EditRecord
{
    protected static string $resource = QuickReplyResource::class;
}
