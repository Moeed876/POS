<?php

namespace App\Http\Resources;

use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $warehouseId = $request->integer('warehouse_id');
        $stock = $warehouseId ? app(InventoryService::class)->available($this->business_id, $warehouseId, $this->id) : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'type' => $this->type,
            'category_id' => $this->category_id,
            'brand_id' => $this->brand_id,
            'unit_id' => $this->unit_id,
            'tax_id' => $this->tax_id,
            'cost_price' => (float) $this->cost_price,
            'sale_price' => (float) $this->sale_price,
            'low_stock_alert' => (int) $this->low_stock_alert,
            'stock' => $stock,
            'track_expiry' => (bool) $this->track_expiry,
            'tax' => $this->whenLoaded('tax', fn () => $this->tax ? [
                'id' => $this->tax->id,
                'name' => $this->tax->name,
                'rate' => (float) $this->tax->rate,
                'type' => $this->tax->type,
            ] : null),
            'variants' => $this->whenLoaded('variants', fn () => $this->variants->map(fn ($variant) => [
                'id' => $variant->id,
                'name' => $variant->name,
                'sku' => $variant->sku,
                'barcode' => $variant->barcode,
                'sale_price' => $variant->sale_price === null ? null : (float) $variant->sale_price,
                'cost_price' => $variant->cost_price === null ? null : (float) $variant->cost_price,
                'attributes' => $variant->attributes ?? [],
            ])),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
