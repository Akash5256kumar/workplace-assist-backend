<?php

namespace App\Http\Resources;

use App\Models\QuickReply;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Preset assistant reply (decision #8).
 *
 * @mixin QuickReply
 */
class QuickReplyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key,
            'text' => $this->text,
            'sortOrder' => $this->sort_order,
        ];
    }
}
