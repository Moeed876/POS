<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-900">Purchase Invoice</h2></x-slot>
    <div class="py-8"><div class="mx-auto max-w-7xl px-4">
        <form method="POST" action="{{ route('purchases.store') }}" class="space-y-6" x-data="{ rows: [0], next: 1, variants: @js($products->mapWithKeys(fn ($product) => [$product->id => $product->variants->map(fn ($variant) => ['id' => $variant->id, 'name' => $variant->name, 'cost' => $variant->cost_price])->values()])) }">@csrf
            <section class="rounded-lg border bg-white p-6"><div class="grid gap-4 md:grid-cols-4">
                <select name="supplier_id" class="rounded-md border-gray-300"><option value="">Supplier</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach</select>
                <select name="warehouse_id" class="rounded-md border-gray-300" required><option value="">Warehouse</option>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>@endforeach</select>
                <select name="status" class="rounded-md border-gray-300"><option value="received">Received</option><option value="draft">Draft</option><option value="partial">Partial</option><option value="cancelled">Cancelled</option></select>
                <select name="payment_status" class="rounded-md border-gray-300"><option value="due">Due</option><option value="partial">Partial</option><option value="paid">Paid</option></select>
                <x-text-input type="date" name="purchase_date" value="{{ now()->toDateString() }}" required/>
            </div></section>
            <section class="rounded-lg border bg-white p-6"><h3 class="font-semibold">Items</h3>
                <template x-for="row in rows" :key="row">
                    <div class="mt-3 grid gap-3 md:grid-cols-[1fr_1fr_90px_110px_110px_110px_1fr_150px_auto]" x-data="{ productId: '' }">
                        <select :name="`items[${row}][product_id]`" x-model="productId" class="rounded-md border-gray-300"><option value="">Product</option>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach</select>
                        <select :name="`items[${row}][product_variant_id]`" class="rounded-md border-gray-300">
                            <option value="">Variant</option>
                            <template x-for="variant in (variants[productId] || [])" :key="variant.id">
                                <option :value="variant.id" x-text="variant.name"></option>
                            </template>
                        </select>
                        <input type="number" step="1" min="1" :name="`items[${row}][quantity]`" placeholder="Buy qty" class="rounded-md border-gray-300 text-sm"/>
                        <input type="number" step="0.0001" :name="`items[${row}][unit_cost]`" placeholder="Cost" class="rounded-md border-gray-300 text-sm"/>
                        <input type="number" step="0.0001" :name="`items[${row}][discount]`" placeholder="Discount" class="rounded-md border-gray-300 text-sm"/>
                        <input type="number" step="0.0001" :name="`items[${row}][tax]`" placeholder="Tax" class="rounded-md border-gray-300 text-sm"/>
                        <input :name="`items[${row}][batch_no]`" placeholder="Batch/Lot" class="rounded-md border-gray-300 text-sm"/>
                        <input type="date" :name="`items[${row}][expiry_date]`" class="rounded-md border-gray-300 text-sm"/>
                        <button type="button" @click="rows = rows.filter((item) => item !== row)" x-show="rows.length > 1" class="rounded-md border border-red-200 px-3 text-sm font-semibold text-red-700">Remove</button>
                    </div>
                </template>
                <button type="button" @click="rows.push(next++)" class="mt-4 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold">Add new item</button>
            </section>
            <div class="flex justify-end"><x-primary-button>Create Purchase</x-primary-button></div>
        </form>
    </div></div>
</x-app-layout>
