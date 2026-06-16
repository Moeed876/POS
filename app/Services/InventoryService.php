<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function available(int $businessId, int $warehouseId, int $productId, ?int $variantId = null, ?int $batchId = null): float
    {
        $query = StockMovement::withoutGlobalScope('business')
            ->where('business_id', $businessId)
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->when($variantId, fn ($query) => $query->where('product_variant_id', $variantId))
            ->when(! $variantId, fn ($query) => $query->whereNull('product_variant_id'))
            ->when($batchId, fn ($query) => $query->where('product_batch_id', $batchId));

        $incoming = (clone $query)->where('direction', 'in')->sum('quantity');
        $outgoing = (clone $query)->where('direction', 'out')->sum('quantity');

        return (float) $incoming - (float) $outgoing;
    }

    public function move(array $data): StockMovement
    {
        Product::withoutGlobalScope('business')
            ->where('business_id', $data['business_id'])
            ->whereKey($data['product_id'])
            ->firstOrFail();

        if ($data['direction'] === 'out') {
            $available = $this->available(
                $data['business_id'],
                $data['warehouse_id'],
                $data['product_id'],
                $data['product_variant_id'] ?? null,
                $data['product_batch_id'] ?? null
            );

            $allowNegative = (bool) ($data['allow_negative_stock'] ?? false);

            if (! $allowNegative && $available < (float) $data['quantity']) {
                throw ValidationException::withMessages([
                    'items' => 'Insufficient stock for product ID '.$data['product_id'].'.',
                ]);
            }
        }

        unset($data['allow_negative_stock']);

        return StockMovement::withoutGlobalScope('business')->create($data);
    }
}
