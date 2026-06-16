<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'opening_balance' => (float) $this->opening_balance,
            'credit_limit' => $this->credit_limit === null ? null : (float) $this->credit_limit,
            'is_walk_in' => (bool) $this->is_walk_in,
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
