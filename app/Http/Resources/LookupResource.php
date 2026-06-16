<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LookupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug ?? null,
            'short_name' => $this->short_name ?? null,
            'rate' => isset($this->rate) ? (float) $this->rate : null,
            'type' => $this->type ?? null,
            'is_active' => (bool) ($this->is_active ?? true),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
