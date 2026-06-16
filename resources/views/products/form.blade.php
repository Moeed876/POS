<x-app-layout>
    @php
        $variantRows = old('variants');

        if ($variantRows === null) {
            $variantRows = $product?->variants?->map(fn ($variant) => [
                'name' => $variant->name,
                'sku' => $variant->sku,
                'barcode' => $variant->barcode,
                'attributes' => data_get($variant->attributes, 'detail', ''),
                'cost_price' => $variant->cost_price,
                'sale_price' => $variant->sale_price,
            ])->values()->all() ?: [
                ['name' => '', 'sku' => '', 'barcode' => '', 'attributes' => '', 'cost_price' => '', 'sale_price' => ''],
            ];
        }
    @endphp

    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-900">{{ $product ? 'Edit Product' : 'New Product' }}</h2></x-slot>
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <form method="POST" enctype="multipart/form-data" action="{{ $product ? route('products.update',$product) : route('products.store') }}" class="space-y-6" x-data="productForm({
                type: @js(old('type', $product?->type ?? 'simple')),
                sku: @js(old('sku', $product?->sku ?? '')),
                variants: @js($variantRows)
            })">
                @csrf @if($product) @method('PUT') @endif
                @if ($errors->any())
                    <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                        <div class="font-semibold">Please correct these fields:</div>
                        <ul class="mt-2 list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <section class="rounded-lg border bg-white p-6 shadow-sm">
                    <div class="grid gap-4 md:grid-cols-3">
                        <div><x-input-label value="Name"/><x-text-input name="name" class="mt-1 w-full" :value="old('name',$product?->name)" required x-on:input="autoSku($event.target.value)"/></div>
                        <div><x-input-label value="SKU"/><x-text-input name="sku" class="mt-1 w-full" x-model="sku" required/></div>
                        <div><x-input-label value="Barcode"/><x-text-input name="barcode" class="mt-1 w-full" :value="old('barcode',$product?->barcode)" placeholder="Leave blank to use SKU"/></div>
                        <input type="hidden" name="new_category_name" x-model="newCategory">
                        <input type="hidden" name="new_brand_name" x-model="newBrand">
                        <div>
                            <x-input-label value="Category"/>
                            <div class="mt-1 grid grid-cols-[1fr_42px] gap-2">
                                <select name="category_id" x-ref="categorySelect" class="w-full rounded-md border-gray-300"><option value="">None</option>@foreach($categories as $row)<option value="{{ $row->id }}" @selected(old('category_id',$product?->category_id)==$row->id)>{{ $row->name }}</option>@endforeach</select>
                                <button type="button" @click="categoryOpen = true" class="rounded-md border border-gray-300 bg-white text-lg font-bold">+</button>
                            </div>
                        </div>
                        <div>
                            <x-input-label value="Brand"/>
                            <div class="mt-1 grid grid-cols-[1fr_42px] gap-2">
                                <select name="brand_id" x-ref="brandSelect" class="w-full rounded-md border-gray-300"><option value="">None</option>@foreach($brands as $row)<option value="{{ $row->id }}" @selected(old('brand_id',$product?->brand_id)==$row->id)>{{ $row->name }}</option>@endforeach</select>
                                <button type="button" @click="brandOpen = true" class="rounded-md border border-gray-300 bg-white text-lg font-bold">+</button>
                            </div>
                        </div>
                        <div><x-input-label value="Unit"/><select name="unit_id" class="mt-1 w-full rounded-md border-gray-300"><option value="">None</option>@foreach($units as $row)<option value="{{ $row->id }}" @selected(old('unit_id',$product?->unit_id)==$row->id)>{{ $row->name }}</option>@endforeach</select></div>
                        <div class="grid grid-cols-3 gap-2">
                            <div class="col-span-1"><x-input-label value="New unit"/><x-text-input name="new_unit_name" class="mt-1 w-full" :value="old('new_unit_name')" placeholder="Box"/></div>
                            <div><x-input-label value="Short"/><x-text-input name="new_unit_short_name" class="mt-1 w-full" :value="old('new_unit_short_name')" placeholder="BOX"/></div>
                            <div><x-input-label value="Factor"/><x-text-input name="new_unit_conversion_factor" type="number" step="0.0001" class="mt-1 w-full" :value="old('new_unit_conversion_factor', 1)"/></div>
                        </div>
                        <div><x-input-label value="Tax"/><select name="tax_id" class="mt-1 w-full rounded-md border-gray-300"><option value="">No tax</option>@foreach($taxes as $row)<option value="{{ $row->id }}" @selected(old('tax_id',$product?->tax_id)==$row->id)>{{ $row->name }} {{ $row->rate }}%</option>@endforeach</select></div>
                        <div><x-input-label value="Type"/><select name="type" x-model="type" class="mt-1 w-full rounded-md border-gray-300"><option value="simple">Simple</option><option value="variant">Variant</option></select></div>
                        <div><x-input-label value="Low stock alert"/><x-text-input type="number" name="low_stock_alert" class="mt-1 w-full" :value="old('low_stock_alert',$product?->low_stock_alert ?? 0)"/></div>
                        <div><x-input-label value="Cost price"/><x-text-input type="number" step="0.0001" name="cost_price" class="mt-1 w-full" :value="old('cost_price',$product?->cost_price ?? 0)" required/></div>
                        <div><x-input-label value="Sale price"/><x-text-input type="number" step="0.0001" name="sale_price" class="mt-1 w-full" :value="old('sale_price',$product?->sale_price ?? 0)" required/></div>
                        <div><x-input-label value="Opening quantity"/><x-text-input type="number" step="1" min="0" name="opening_stock" class="mt-1 w-full" :value="old('opening_stock', $product ? number_format($product->stock_quantity ?? 0, 0, '.', '') : 0)" placeholder="Initial stock qty"/></div>
                        <div><x-input-label value="Opening stock warehouse"/><select name="opening_stock_warehouse_id" class="mt-1 w-full rounded-md border-gray-300"><option value="">Select warehouse</option>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected((string) old('opening_stock_warehouse_id', $warehouses->first()?->id) === (string) $warehouse->id)>{{ $warehouse->name }}</option>@endforeach</select></div>
                        <div><x-input-label value="Image"/><input type="file" name="image" class="mt-1 block w-full text-sm"></div>
                        <input type="hidden" name="track_expiry" value="0">
                        <input type="hidden" name="is_active" value="1">
                    </div>
                </section>
                <section x-show="type === 'variant'" x-cloak class="rounded-lg border bg-white p-6 shadow-sm">
                    <h3 class="font-semibold">Variants</h3>
                    <template x-for="(variant, index) in variants" :key="index">
                        <div class="mt-3 grid gap-3 md:grid-cols-[1fr_1fr_1fr_1fr_120px_120px_auto]">
                            <input :name="`variants[${index}][name]`" x-model="variant.name" placeholder="Size/color/strength" class="rounded-md border-gray-300 text-sm">
                            <input :name="`variants[${index}][sku]`" x-model="variant.sku" placeholder="Variant SKU" class="rounded-md border-gray-300 text-sm">
                            <input :name="`variants[${index}][barcode]`" x-model="variant.barcode" placeholder="Barcode" class="rounded-md border-gray-300 text-sm">
                            <input :name="`variants[${index}][attributes]`" x-model="variant.attributes" placeholder="Attributes" class="rounded-md border-gray-300 text-sm">
                            <input :name="`variants[${index}][cost_price]`" x-model="variant.cost_price" type="number" step="0.0001" placeholder="Cost" class="rounded-md border-gray-300 text-sm">
                            <input :name="`variants[${index}][sale_price]`" x-model="variant.sale_price" type="number" step="0.0001" placeholder="Sale" class="rounded-md border-gray-300 text-sm">
                            <button type="button" @click="removeVariant(index)" class="rounded-md border border-red-200 px-3 text-sm font-semibold text-red-700">Remove</button>
                        </div>
                    </template>
                    <button type="button" @click="addVariant()" class="mt-4 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold">Add more variant row</button>
                </section>
                <div class="flex justify-end"><x-primary-button>Save Product</x-primary-button></div>

                <div x-show="categoryOpen" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-gray-900/40 p-4">
                    <div class="w-full max-w-sm rounded-lg bg-white p-5 shadow-xl">
                        <h3 class="font-semibold text-gray-900">Add category</h3>
                        <input x-model="categoryName" class="mt-4 w-full rounded-md border-gray-300" placeholder="Category name">
                        <div class="mt-4 flex justify-end gap-2">
                            <button type="button" @click="categoryOpen = false" class="rounded-md border px-4 py-2 text-sm font-semibold">Cancel</button>
                            <button type="button" @click="saveCategory()" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white">Save</button>
                        </div>
                    </div>
                </div>

                <div x-show="brandOpen" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-gray-900/40 p-4">
                    <div class="w-full max-w-sm rounded-lg bg-white p-5 shadow-xl">
                        <h3 class="font-semibold text-gray-900">Add brand</h3>
                        <input x-model="brandName" class="mt-4 w-full rounded-md border-gray-300" placeholder="Brand name">
                        <div class="mt-4 flex justify-end gap-2">
                            <button type="button" @click="brandOpen = false" class="rounded-md border px-4 py-2 text-sm font-semibold">Cancel</button>
                            <button type="button" @click="saveBrand()" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white">Save</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <script>
        function productForm(initial) {
            return {
                type: initial.type || 'simple',
                sku: initial.sku || '',
                variants: initial.variants && initial.variants.length ? initial.variants : [{ name: '', sku: '', barcode: '', attributes: '', cost_price: '', sale_price: '' }],
                categoryOpen: false,
                brandOpen: false,
                categoryName: '',
                brandName: '',
                newCategory: '',
                newBrand: '',
                autoSku(name) {
                    if (this.sku) return;
                    this.sku = String(name || '').trim().toUpperCase().replace(/[^A-Z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 40);
                },
                addOption(select, label) {
                    const option = new Option(label, '');
                    option.dataset.inline = '1';
                    select.add(option);
                    select.value = '';
                },
                saveCategory() {
                    const label = this.categoryName.trim();
                    if (!label) return;
                    this.newCategory = label;
                    this.addOption(this.$refs.categorySelect, label);
                    this.categoryName = '';
                    this.categoryOpen = false;
                },
                saveBrand() {
                    const label = this.brandName.trim();
                    if (!label) return;
                    this.newBrand = label;
                    this.addOption(this.$refs.brandSelect, label);
                    this.brandName = '';
                    this.brandOpen = false;
                },
                addVariant() { this.variants.push({ name: '', sku: '', barcode: '', attributes: '', cost_price: '', sale_price: '' }); },
                removeVariant(index) {
                    if (this.variants.length === 1) return;
                    this.variants.splice(index, 1);
                },
            };
        }
    </script>
</x-app-layout>
