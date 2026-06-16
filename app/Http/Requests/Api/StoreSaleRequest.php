<?php

namespace App\Http\Requests\Api;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreSaleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $businessId = $this->user()?->business_id;

        if (! $businessId) {
            return;
        }

        $items = collect($this->input('items', []))->map(function (array $item) use ($businessId) {
            if (empty($item['product_id']) && ! empty($item['barcode'])) {
                $item['product_id'] = Product::withoutGlobalScope('business')
                    ->where('business_id', $businessId)
                    ->where('barcode', $item['barcode'])
                    ->value('id');
            }

            return $item;
        })->all();

        $this->merge(['items' => $items]);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('sales.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['nullable', 'integer'],
            'warehouse_id' => ['required', 'integer'],
            'customer_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:draft,held,finalized'],
            'payment_status' => ['nullable', 'in:paid,partial,due'],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'integer', 'required_without:items.*.barcode'],
            'items.*.barcode' => ['nullable', 'string', 'max:255'],
            'items.*.product_variant_id' => ['nullable', 'integer'],
            'items.*.product_batch_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax' => ['nullable', 'numeric', 'min:0'],
            'payments' => ['nullable', 'array'],
            'payments.*.method' => ['required_with:payments', 'in:cash,card,bank,mobile_wallet,credit'],
            'payments.*.amount' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $warehouseId = $this->integer('warehouse_id');
                $businessId = $this->user()?->business_id;

                if ($warehouseId && $businessId && ! Warehouse::withoutGlobalScope('business')->where('business_id', $businessId)->whereKey($warehouseId)->exists()) {
                    $validator->errors()->add('warehouse_id', 'The warehouse does not belong to your business.');
                }

                if ($this->filled('branch_id') && ! Branch::withoutGlobalScope('business')->where('business_id', $businessId)->whereKey($this->integer('branch_id'))->exists()) {
                    $validator->errors()->add('branch_id', 'The branch does not belong to your business.');
                }

                if ($this->filled('customer_id') && ! Customer::withoutGlobalScope('business')->where('business_id', $businessId)->whereKey($this->integer('customer_id'))->exists()) {
                    $validator->errors()->add('customer_id', 'The customer does not belong to your business.');
                }

                $items = $this->input('items', []);
                foreach ($items as $index => $item) {
                    $productId = $item['product_id'] ?? null;
                    if (! $productId && ! empty($item['barcode'])) {
                        $productId = Product::withoutGlobalScope('business')
                            ->where('business_id', $businessId)
                            ->where('barcode', $item['barcode'])
                            ->value('id');
                    }

                    if (! $productId || ! Product::withoutGlobalScope('business')->where('business_id', $businessId)->whereKey($productId)->exists()) {
                        $validator->errors()->add("items.$index.product_id", 'The product does not belong to your business.');
                    }
                }
            },
        ];
    }

}
