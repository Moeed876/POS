<?php

namespace App\Http\Requests\Api;

use App\Models\Branch;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Warehouse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('purchases.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['nullable', 'integer'],
            'warehouse_id' => ['required', 'integer'],
            'supplier_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:draft,received,partial,cancelled'],
            'payment_status' => ['nullable', 'in:paid,partial,due'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.product_variant_id' => ['nullable', 'integer'],
            'items.*.product_batch_id' => ['nullable', 'integer'],
            'items.*.batch_no' => ['nullable', 'string', 'max:255'],
            'items.*.expiry_date' => ['nullable', 'date'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $businessId = $this->user()->business_id;

                if (! Warehouse::withoutGlobalScope('business')->where('business_id', $businessId)->whereKey($this->integer('warehouse_id'))->exists()) {
                    $validator->errors()->add('warehouse_id', 'The warehouse does not belong to your business.');
                }

                if ($this->filled('branch_id') && ! Branch::withoutGlobalScope('business')->where('business_id', $businessId)->whereKey($this->integer('branch_id'))->exists()) {
                    $validator->errors()->add('branch_id', 'The branch does not belong to your business.');
                }

                if ($this->filled('supplier_id') && ! Supplier::withoutGlobalScope('business')->where('business_id', $businessId)->whereKey($this->integer('supplier_id'))->exists()) {
                    $validator->errors()->add('supplier_id', 'The supplier does not belong to your business.');
                }

                foreach ($this->input('items', []) as $index => $item) {
                    if (! Product::withoutGlobalScope('business')->where('business_id', $businessId)->whereKey($item['product_id'] ?? null)->exists()) {
                        $validator->errors()->add("items.$index.product_id", 'The product does not belong to your business.');
                    }
                }
            },
        ];
    }
}
