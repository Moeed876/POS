<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold text-gray-900">Products</h2>
            @can('products.create')
                <a href="{{ route('products.create') }}" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white">New Product</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <form class="mb-4">
                <input name="q" value="{{ request('q') }}" class="w-full rounded-md border-gray-300" placeholder="Search product, SKU, barcode">
            </form>

            <div class="overflow-hidden rounded-lg border bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-[900px] divide-y text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Product</th>
                                <th class="px-4 py-3">Category</th>
                                <th class="px-4 py-3">Unit</th>
                                <th class="px-4 py-3 text-right">Qty</th>
                                <th class="px-4 py-3 text-right">Cost</th>
                                <th class="px-4 py-3 text-right">Sale</th>
                                <th class="px-4 py-3">Barcode</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($products as $product)
                                <tr>
                                    <td class="px-4 py-3 font-semibold">
                                        {{ $product->name }}
                                        <div class="text-xs text-gray-500">{{ $product->sku }} / {{ ucfirst($product->type) }}</div>
                                    </td>
                                    <td class="px-4 py-3">{{ $product->category?->name ?? '-' }}</td>
                                    <td class="px-4 py-3">{{ $product->unit?->short_name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ number_format($product->stock_quantity ?? 0, 0) }}</td>
                                    <td class="px-4 py-3 text-right">{{ number_format($product->cost_price, 2) }}</td>
                                    <td class="px-4 py-3 text-right">{{ number_format($product->sale_price, 2) }}</td>
                                    <td class="px-4 py-3">
                                        @if ($product->barcode)
                                            <div class="flex min-w-40 flex-col gap-1">
                                                <img class="h-8 w-40 object-contain object-left" src="{{ route('products.barcode', $product) }}" alt="{{ $product->barcode }}">
                                                <span class="text-xs text-gray-600">{{ $product->barcode }}</span>
                                            </div>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a class="font-semibold text-gray-900" href="{{ route('products.edit', $product) }}">Edit</a>
                                        @can('products.delete')
                                            <form method="POST" action="{{ route('products.destroy', $product) }}" class="ml-3 inline">
                                                @csrf
                                                @method('DELETE')
                                                <button class="font-semibold text-red-700">Delete</button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-8 text-center text-gray-500">No products found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-4">{{ $products->links() }}</div>
        </div>
    </div>
</x-app-layout>
