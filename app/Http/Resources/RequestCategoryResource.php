<?php

namespace App\Http\Resources;

use App\Models\RequestCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Category with names in every language (decision #9).
 *
 * @mixin RequestCategory
 */
class RequestCategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'iconKey' => $this->icon_key,
            'name' => $this->name,
            'isActive' => $this->is_active,
            'sortOrder' => $this->sort_order,
        ];
    }
}
