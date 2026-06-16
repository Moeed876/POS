<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Purchase;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(private InventoryService $inventory, private AuditService $audit)
    {
    }

    public function create(array $payload, int $businessId, int $userId): Purchase
    {
        return DB::transaction(function () use ($payload, $businessId, $userId) {
            $purchase = Purchase::withoutGlobalScope('business')->create([
                'business_id' => $businessId,
                'branch_id' => $payload['branch_id'] ?? null,
                'warehouse_id' => $payload['warehouse_id'],
                'supplier_id' => $payload['supplier_id'] ?? null,
                'created_by' => $userId,
                'invoice_no' => $payload['invoice_no'] ?? $this->nextNumber('PUR', $businessId),
                'status' => $payload['status'] ?? 'received',
                'payment_status' => $payload['payment_status'] ?? 'due',
                'purchase_date' => $payload['purchase_date'] ?? today(),
            ]);

            $subtotal = $taxTotal = $discountTotal = 0;

            foreach ($payload['items'] as $item) {
                $product = Product::withoutGlobalScope('business')->where('business_id', $businessId)->findOrFail($item['product_id']);
                $batchId = $item['product_batch_id'] ?? null;
                if (! $batchId && ! empty($item['batch_no'])) {
                    $batchId = ProductBatch::withoutGlobalScope('business')->firstOrCreate([
                        'business_id' => $businessId,
                        'product_id' => $product->id,
                        'product_variant_id' => $item['product_variant_id'] ?? null,
                        'batch_no' => $item['batch_no'],
                    ], ['expiry_date' => $item['expiry_date'] ?? null])->id;
                }
                $quantity = (float) $item['quantity'];
                $unitCost = (float) ($item['unit_cost'] ?? $product->cost_price);
                $discount = (float) ($item['discount'] ?? 0);
                $tax = (float) ($item['tax'] ?? 0);
                $lineTotal = ($quantity * $unitCost) - $discount + $tax;

                $purchase->items()->withoutGlobalScope('business')->create([
                    'business_id' => $businessId,
                    'product_id' => $product->id,
                    'product_variant_id' => $item['product_variant_id'] ?? null,
                    'product_batch_id' => $batchId,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'discount' => $discount,
                    'tax' => $tax,
                    'line_total' => $lineTotal,
                ]);

                if (in_array($purchase->status, ['received', 'partial'], true)) {
                    $this->inventory->move([
                        'business_id' => $businessId,
                        'branch_id' => $payload['branch_id'] ?? null,
                        'warehouse_id' => $payload['warehouse_id'],
                        'product_id' => $product->id,
                        'product_variant_id' => $item['product_variant_id'] ?? null,
                        'product_batch_id' => $batchId,
                        'created_by' => $userId,
                        'reference_type' => Purchase::class,
                        'reference_id' => $purchase->id,
                        'direction' => 'in',
                        'quantity' => $quantity,
                        'unit_cost' => $unitCost,
                    ]);
                }

                $subtotal += $quantity * $unitCost;
                $taxTotal += $tax;
                $discountTotal += $discount;
            }

            $purchase->update([
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'discount_total' => $discountTotal,
                'grand_total' => $subtotal - $discountTotal + $taxTotal,
            ]);

            $this->audit->log('purchase.created', $purchase, [], $purchase->fresh()->toArray());

            return $purchase->load('items');
        });
    }

    private function nextNumber(string $prefix, int $businessId): string
    {
        return $prefix.'-'.now()->format('Ymd').'-'.str_pad((string) (Purchase::withoutGlobalScope('business')->where('business_id', $businessId)->count() + 1), 5, '0', STR_PAD_LEFT);
    }
}
