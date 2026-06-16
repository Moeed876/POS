<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Payment;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function __construct(private InventoryService $inventory, private AuditService $audit, private SettingService $settings)
    {
    }

    public function create(array $payload, int $businessId, int $userId): Sale
    {
        return DB::transaction(function () use ($payload, $businessId, $userId) {
            $items = collect($payload['items']);
            $subtotal = 0;
            $taxTotal = 0;
            $discountTotal = (float) ($payload['discount_total'] ?? 0);
            $invoiceDiscount = (float) ($payload['discount_total'] ?? 0);
            $lineGrandTotal = 0;

            $allowNegativeStock = $this->settings->allowNegativeStock($businessId);

            $sale = Sale::withoutGlobalScope('business')->create([
                'business_id' => $businessId,
                'branch_id' => $payload['branch_id'] ?? null,
                'warehouse_id' => $payload['warehouse_id'],
                'customer_id' => $payload['customer_id'] ?? null,
                'created_by' => $userId,
                'invoice_no' => $payload['invoice_no'] ?? $this->nextNumber('SAL', $businessId),
                'status' => $payload['status'] ?? 'finalized',
                'payment_status' => $payload['payment_status'] ?? 'paid',
                'sale_date' => $payload['sale_date'] ?? now(),
                'payments' => $payload['payments'] ?? [['method' => 'cash', 'amount' => 0]],
            ]);

            foreach ($items as $item) {
                $product = Product::withoutGlobalScope('business')->where('business_id', $businessId)->findOrFail($item['product_id']);
                $quantity = (float) $item['quantity'];
                $unitPrice = (float) ($item['unit_price'] ?? $product->sale_price);
                $discount = (float) ($item['discount'] ?? 0);
                $tax = (float) ($item['tax'] ?? $this->lineTax($product, $quantity, $unitPrice, $discount));
                $base = max(0, ($quantity * $unitPrice) - $discount);
                $lineTotal = $base + ($product->tax?->type === 'exclusive' ? $tax : 0);

                $sale->items()->withoutGlobalScope('business')->create([
                    'business_id' => $businessId,
                    'product_id' => $product->id,
                    'product_variant_id' => $item['product_variant_id'] ?? null,
                    'product_batch_id' => $item['product_batch_id'] ?? null,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'unit_cost' => $product->cost_price,
                    'discount' => $discount,
                    'tax' => $tax,
                    'line_total' => $lineTotal,
                ]);

                if ($sale->status === 'finalized') {
                    $this->inventory->move([
                        'business_id' => $businessId,
                        'branch_id' => $payload['branch_id'] ?? null,
                        'warehouse_id' => $payload['warehouse_id'],
                        'product_id' => $product->id,
                        'product_variant_id' => $item['product_variant_id'] ?? null,
                        'product_batch_id' => $item['product_batch_id'] ?? null,
                        'created_by' => $userId,
                        'reference_type' => Sale::class,
                        'reference_id' => $sale->id,
                        'direction' => 'out',
                        'quantity' => $quantity,
                        'unit_cost' => $product->cost_price,
                        'allow_negative_stock' => (bool) ($payload['allow_negative_stock'] ?? $allowNegativeStock),
                    ]);
                }

                $subtotal += $quantity * $unitPrice;
                $taxTotal += $tax;
                $discountTotal += $discount;
                $lineGrandTotal += $lineTotal;
            }

            $grandTotal = max(0, $lineGrandTotal - $invoiceDiscount);

            $sale->update([
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'discount_total' => $discountTotal,
                'grand_total' => $grandTotal,
            ]);

            $paidTotal = 0.0;
            foreach ($payload['payments'] ?? [] as $payment) {
                $amount = min((float) ($payment['amount'] ?? 0), max(0, $grandTotal - $paidTotal));
                if ($amount <= 0 || $sale->status !== 'finalized') {
                    continue;
                }

                Payment::withoutGlobalScope('business')->create([
                    'business_id' => $businessId,
                    'customer_id' => $sale->customer_id,
                    'created_by' => $userId,
                    'payable_type' => Sale::class,
                    'payable_id' => $sale->id,
                    'direction' => 'received',
                    'method' => $payment['method'] ?? 'cash',
                    'amount' => $amount,
                    'paid_at' => now()->toDateString(),
                ]);

                $paidTotal += $amount;
            }

            if ($sale->status === 'finalized') {
                $sale->update([
                    'payment_status' => $paidTotal <= 0 ? 'due' : ($paidTotal >= $grandTotal ? 'paid' : 'partial'),
                    'payments' => collect($payload['payments'] ?? [])
                        ->map(fn ($payment) => [
                            'method' => $payment['method'] ?? 'cash',
                            'amount' => min((float) ($payment['amount'] ?? 0), $grandTotal),
                        ])
                        ->all(),
                ]);
            }

            $this->audit->log('sale.created', $sale, [], $sale->fresh()->toArray());

            return $sale->load('items');
        });
    }

    public function return(Sale $sale, int $userId): Sale
    {
        return DB::transaction(function () use ($sale, $userId) {
            $sale = Sale::withoutGlobalScope('business')->with('items')->findOrFail($sale->id);

            if (! in_array($sale->status, ['finalized'], true)) {
                return $sale;
            }

            foreach ($sale->items as $item) {
                $this->inventory->move([
                    'business_id' => $sale->business_id,
                    'branch_id' => $sale->branch_id,
                    'warehouse_id' => $sale->warehouse_id,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'product_batch_id' => $item->product_batch_id,
                    'created_by' => $userId,
                    'reference_type' => Sale::class,
                    'reference_id' => $sale->id,
                    'direction' => 'in',
                    'quantity' => $item->quantity,
                    'unit_cost' => $item->unit_cost,
                    'notes' => 'Sale return',
                ]);
            }

            $old = $sale->toArray();
            $sale->update(['status' => 'returned', 'payment_status' => 'paid']);
            $this->audit->log('sale.returned', $sale, $old, $sale->fresh()->toArray());

            return $sale->fresh('items');
        });
    }

    public function payHeld(Sale $sale, int $userId, string $paymentMethod = 'cash', ?float $amount = null): Sale
    {
        return DB::transaction(function () use ($sale, $userId, $paymentMethod, $amount) {
            $sale = Sale::withoutGlobalScope('business')->with('items')->findOrFail($sale->id);

            if ($sale->status !== 'held') {
                return $sale;
            }

            $allowNegativeStock = $this->settings->allowNegativeStock($sale->business_id);

            foreach ($sale->items as $item) {
                $this->inventory->move([
                    'business_id' => $sale->business_id,
                    'branch_id' => $sale->branch_id,
                    'warehouse_id' => $sale->warehouse_id,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'product_batch_id' => $item->product_batch_id,
                    'created_by' => $userId,
                    'reference_type' => Sale::class,
                    'reference_id' => $sale->id,
                    'direction' => 'out',
                    'quantity' => $item->quantity,
                    'unit_cost' => $item->unit_cost,
                    'allow_negative_stock' => $allowNegativeStock,
                ]);
            }

            Payment::withoutGlobalScope('business')->create([
                'business_id' => $sale->business_id,
                'customer_id' => $sale->customer_id,
                'created_by' => $userId,
                'payable_type' => Sale::class,
                'payable_id' => $sale->id,
                'direction' => 'received',
                'method' => $paymentMethod,
                'amount' => min((float) ($amount ?? $sale->grand_total), (float) $sale->grand_total),
                'paid_at' => now()->toDateString(),
            ]);

            $old = $sale->toArray();
            $paidAmount = min((float) ($amount ?? $sale->grand_total), (float) $sale->grand_total);
            $sale->update([
                'status' => 'finalized',
                'payment_status' => $paidAmount >= (float) $sale->grand_total ? 'paid' : 'partial',
                'payments' => [['method' => $paymentMethod, 'amount' => $paidAmount]],
            ]);
            $this->audit->log('sale.paid-held', $sale, $old, $sale->fresh()->toArray());

            return $sale->fresh('items');
        });
    }

    private function lineTax(Product $product, float $quantity, float $unitPrice, float $discount): float
    {
        if (! $product->tax || ! $product->tax->is_active) {
            return 0.0;
        }

        $base = max(0, ($quantity * $unitPrice) - $discount);
        $rate = (float) $product->tax->rate / 100;

        if ($product->tax->type === 'inclusive') {
            return $base - ($base / (1 + $rate));
        }

        return $base * $rate;
    }

    private function nextNumber(string $prefix, int $businessId): string
    {
        return $prefix.'-'.now()->format('Ymd').'-'.str_pad((string) (Sale::withoutGlobalScope('business')->where('business_id', $businessId)->count() + 1), 5, '0', STR_PAD_LEFT);
    }
}
