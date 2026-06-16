<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-900">{{ __('POS') }}</h2>
                <p class="text-sm text-gray-500">{{ $warehouse?->name ?? 'No warehouse configured' }} {{ $allowNegativeStock ? '- negative stock allowed' : '' }}</p>
            </div>
            <form method="GET" action="{{ route('pos.index') }}" class="w-full sm:w-96">
                <input name="q" value="{{ request('q') }}" type="search" placeholder="{{ __('Search name, SKU, barcode') }}" class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-gray-900 focus:ring-gray-900">
            </form>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto grid max-w-7xl gap-5 px-4 sm:px-6 lg:grid-cols-[1fr_420px] lg:px-8" x-data="posCart()">
            <section class="grid content-start gap-3 {{ $posLayout === 'compact' ? 'xl:grid-cols-4 sm:grid-cols-3' : 'sm:grid-cols-2 xl:grid-cols-3' }}">
                @foreach ($products as $product)
                    <button type="button" @click="add({ id: {{ $product->id }}, name: @js($product->name), sku: @js($product->sku), price: {{ (float) $product->sale_price }}, stock: {{ (float) ($product->stock_quantity ?? 0) }}, taxRate: {{ (float) ($product->tax?->rate ?? 0) }}, taxType: @js($product->tax?->type ?? 'exclusive'), variants: @js($product->variants->map(fn ($variant) => ['id' => $variant->id, 'name' => $variant->name, 'sku' => $variant->sku, 'price' => (float) ($variant->sale_price ?? $product->sale_price)])->values()) })" class="rounded-lg border border-gray-200 bg-white p-4 text-left shadow-sm transition hover:border-gray-400">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-gray-900">{{ $product->name }}</h3>
                                <p class="mt-1 text-xs text-gray-500">{{ $product->sku }} {{ $product->barcode ? '/ '.$product->barcode : '' }}</p>
                                <p class="mt-2 text-xs font-semibold text-emerald-700">Qty: {{ number_format($product->stock_quantity ?? 0, 0) }}</p>
                                <p class="mt-1 text-xs text-gray-500">Tax: {{ $product->tax ? ucfirst($product->tax->type).' '.$product->tax->rate.'%' : 'No tax' }}</p>
                            </div>
                            <span class="rounded bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-700">{{ number_format($product->sale_price, 2) }}</span>
                        </div>
                    </button>
                @endforeach
            </section>

            <aside class="space-y-4">
                <form method="POST" action="{{ route('pos.sales.store') }}" class="overflow-hidden rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                    @csrf
                    <input type="hidden" name="status" :value="status">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <select name="warehouse_id" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-gray-900 focus:ring-gray-900" required>
                            @foreach ($warehouses as $option)
                                <option value="{{ $option->id }}" @selected($warehouse?->id === $option->id)>{{ $option->name }}</option>
                            @endforeach
                        </select>
                        <select name="customer_id" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-gray-900 focus:ring-gray-900">
                            <option value="">Walk-in customer</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mt-4 space-y-3">
                        <template x-for="(item, index) in items" :key="item.product_id">
                            <div class="rounded-md border border-gray-200 p-3">
                                <input type="hidden" :name="`items[${index}][product_id]`" :value="item.product_id">
                                <input type="hidden" :name="`items[${index}][product_variant_id]`" :value="item.product_variant_id || ''">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="text-sm font-semibold text-gray-900" x-text="item.name"></div>
                                        <div class="text-xs text-gray-500" x-text="item.sku"></div>
                                    </div>
                                    <button type="button" @click="remove(index)" class="text-sm font-semibold text-red-700">Remove</button>
                                </div>
                                <div class="mt-3 grid gap-2">
                                    <template x-if="item.variants.length">
                                        <select x-model.number="item.product_variant_id" @change="selectVariant(item)" class="w-full rounded-md border-gray-300 text-sm">
                                            <template x-for="variant in item.variants" :key="variant.id">
                                                <option :value="variant.id" x-text="`${variant.name} - ${Number(variant.price).toFixed(2)}`"></option>
                                            </template>
                                        </select>
                                    </template>
                                    <div class="grid grid-cols-[32px_minmax(0,1fr)_32px] gap-2">
                                        <button type="button" @click="decrease(item)" class="rounded-md border border-gray-300 text-sm font-semibold">-</button>
                                        <input :name="`items[${index}][quantity]`" x-model.number="item.quantity" @change="clamp(item)" type="number" min="1" :max="maxQuantity(item)" step="1" class="min-w-0 rounded-md border-gray-300 text-sm">
                                        <button type="button" @click="increase(item)" class="rounded-md border border-gray-300 text-sm font-semibold">+</button>
                                    </div>
                                    <div class="grid grid-cols-3 gap-2">
                                        <input :name="`items[${index}][unit_price]`" x-model.number="item.unit_price" type="number" min="0" step="0.01" class="min-w-0 rounded-md border-gray-300 text-sm">
                                        <input :name="`items[${index}][discount]`" x-model.number="item.discount" type="number" min="0" step="0.01" class="min-w-0 rounded-md border-gray-300 text-sm">
                                        <input :name="`items[${index}][tax]`" :value="lineTax(item).toFixed(2)" type="number" readonly class="min-w-0 rounded-md border-gray-200 bg-gray-50 text-sm">
                                    </div>
                                </div>
                            </div>
                        </template>
                        <div x-show="cartNotice" x-text="cartNotice" class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-medium text-amber-800"></div>
                        <div x-show="items.length === 0" class="rounded-md border border-dashed border-gray-300 py-8 text-center text-sm text-gray-500">Cart is empty.</div>
                    </div>

                    <div class="mt-4 grid gap-3">
                        <div class="grid grid-cols-2 gap-2">
                            <input name="discount_total" x-model.number="invoiceDiscount" type="number" min="0" step="0.01" placeholder="Invoice discount" class="rounded-md border-gray-300 text-sm">
                            <select name="payment_method" class="rounded-md border-gray-300 text-sm">
                                @foreach (['cash', 'card', 'bank', 'mobile_wallet', 'credit'] as $method)
                                    <option value="{{ $method }}">{{ ucwords(str_replace('_', ' ', $method)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="block">
                                <span class="mb-1 block text-xs font-semibold text-gray-600">{{ __('Customer paid') }}</span>
                                <input x-model.number="customerPaid" type="number" min="0" step="0.01" placeholder="0.00" class="w-full rounded-md border-gray-300 text-sm">
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-semibold text-gray-600">{{ __('Change back') }}</span>
                                <input :value="changeBack().toFixed(2)" type="number" readonly class="w-full rounded-md border-gray-200 bg-gray-50 text-sm font-semibold">
                            </label>
                        </div>
                        <input type="hidden" name="payment_status" :value="paymentStatus()">
                        <input name="payment_amount" :value="paidAmount().toFixed(2)" type="hidden">
                        <div class="rounded-md bg-gray-50 p-3 text-sm">
                            <div class="flex justify-between"><span>{{ __('Subtotal') }}</span><strong x-text="subtotal().toFixed(2)"></strong></div>
                            <div class="flex justify-between"><span>{{ __('Tax') }}</span><strong x-text="taxTotal().toFixed(2)"></strong></div>
                            <div class="flex justify-between"><span>{{ __('Discount') }}</span><strong x-text="discountTotal().toFixed(2)"></strong></div>
                            <div class="mt-2 flex justify-between border-t border-gray-200 pt-2 text-base"><span>{{ __('Total') }}</span><strong x-text="grandTotal().toFixed(2)"></strong></div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="submit" @click="status = 'held'" :disabled="items.length === 0" class="rounded-md border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-800 hover:bg-gray-50 disabled:opacity-50">Hold</button>
                            <button type="submit" @click="status = 'finalized'" :disabled="items.length === 0" class="rounded-md bg-emerald-700 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-600 disabled:opacity-50">Finalize</button>
                        </div>
                    </div>
                </form>

                <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
                    <div class="border-b border-gray-200 px-4 py-3 text-sm font-semibold text-gray-900">Held sales</div>
                    <div class="divide-y divide-gray-100">
                        @forelse ($heldSales as $sale)
                            <div class="px-4 py-3 text-sm">
                                <div class="flex items-center justify-between gap-3">
                                    <a href="{{ route('sales.receipt', $sale) }}" class="font-medium text-gray-900 hover:underline">{{ $sale->invoice_no }}</a>
                                    <span>{{ number_format($sale->grand_total, 2) }}</span>
                                </div>
                                <form method="POST" action="{{ route('sales.pay-held', $sale) }}" class="mt-2 grid grid-cols-[1fr_96px_auto] gap-2">
                                    @csrf
                                    <select name="payment_method" class="rounded-md border-gray-300 text-xs">
                                        @foreach (['cash', 'card', 'bank', 'mobile_wallet', 'credit'] as $method)
                                            <option value="{{ $method }}">{{ ucwords(str_replace('_', ' ', $method)) }}</option>
                                        @endforeach
                                    </select>
                                    <input name="amount" type="number" min="0.01" step="0.01" value="{{ number_format($sale->grand_total, 2, '.', '') }}" class="min-w-0 rounded-md border-gray-300 text-xs">
                                    <button class="rounded-md bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white">Pay</button>
                                </form>
                                <form method="POST" action="{{ route('sales.held.destroy', $sale) }}" class="mt-2">
                                    @csrf
                                    @method('DELETE')
                                    <button class="w-full rounded-md border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700">Delete Held Sale</button>
                                </form>
                            </div>
                        @empty
                            <div class="px-4 py-6 text-center text-sm text-gray-500">No held sales.</div>
                        @endforelse
                    </div>
                </div>
            </aside>
        </div>
    </div>

    <script>
        function posCart() {
            return {
                items: [],
                invoiceDiscount: 0,
                status: 'finalized',
                allowNegativeStock: @js($allowNegativeStock),
                cartNotice: '',
                customerPaid: 0,
                add(product) {
                    this.cartNotice = '';
                    if (! this.allowNegativeStock && Number(product.stock || 0) < 1) {
                        this.cartNotice = `${product.name} has no stock available.`;
                        return;
                    }
                    const existing = this.items.find((item) => item.product_id === product.id);
                    if (existing) {
                        this.increase(existing);
                        return;
                    }
                    const variants = product.variants || [];
                    const selected = variants[0] || null;
                    this.items.push({ product_id: product.id, product_variant_id: selected ? selected.id : null, variants, name: product.name, sku: selected ? selected.sku : product.sku, stock: Number(product.stock || 0), quantity: 1, unit_price: selected ? Number(selected.price || product.price) : product.price, discount: 0, taxRate: product.taxRate, taxType: product.taxType });
                },
                selectVariant(item) {
                    const selected = item.variants.find((variant) => Number(variant.id) === Number(item.product_variant_id));
                    if (!selected) return;
                    item.sku = selected.sku;
                    item.unit_price = Number(selected.price || item.unit_price);
                },
                maxQuantity(item) { return this.allowNegativeStock ? null : Math.max(1, Math.floor(Number(item.stock || 0))); },
                clamp(item) {
                    this.cartNotice = '';
                    item.quantity = Math.max(1, Math.floor(Number(item.quantity || 1)));
                    const max = this.maxQuantity(item);
                    if (max !== null && item.quantity > max) {
                        item.quantity = max;
                        this.cartNotice = `${item.name} only has ${max} available.`;
                    }
                },
                increase(item) {
                    item.quantity = Math.max(1, Number(item.quantity || 0) + 1);
                    this.clamp(item);
                },
                decrease(item) {
                    item.quantity = Math.max(1, Number(item.quantity || 1) - 1);
                    this.clamp(item);
                },
                remove(index) { this.items.splice(index, 1); },
                lineTax(item) {
                    const base = Math.max(0, (Number(item.quantity || 0) * Number(item.unit_price || 0)) - Number(item.discount || 0));
                    const rate = Number(item.taxRate || 0) / 100;
                    return item.taxType === 'inclusive' ? base - (base / (1 + rate)) : base * rate;
                },
                lineTotal(item) {
                    const base = Math.max(0, (Number(item.quantity || 0) * Number(item.unit_price || 0)) - Number(item.discount || 0));
                    return item.taxType === 'inclusive' ? base : base + this.lineTax(item);
                },
                subtotal() { return this.items.reduce((sum, item) => sum + (Number(item.quantity || 0) * Number(item.unit_price || 0)), 0); },
                taxTotal() { return this.items.reduce((sum, item) => sum + this.lineTax(item), 0); },
                discountTotal() { return this.items.reduce((sum, item) => sum + Number(item.discount || 0), Number(this.invoiceDiscount || 0)); },
                grandTotal() { return Math.max(0, this.items.reduce((sum, item) => sum + this.lineTotal(item), 0) - Number(this.invoiceDiscount || 0)); },
                paidAmount() {
                    const tendered = Number(this.customerPaid || 0);
                    return this.status === 'held' ? 0 : Math.min(Math.max(0, tendered), this.grandTotal());
                },
                changeBack() { return Math.max(0, Number(this.customerPaid || 0) - this.grandTotal()); },
                paymentStatus() {
                    if (this.status === 'held') {
                        return 'due';
                    }
                    const paid = this.paidAmount();
                    if (paid <= 0) {
                        return 'due';
                    }
                    return paid >= this.grandTotal() ? 'paid' : 'partial';
                },
            };
        }
    </script>
</x-app-layout>
