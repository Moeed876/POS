<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-xl font-semibold text-gray-900">{{ __('Inventory') }}</h2>
            <div x-data="{ open: false }" class="relative">
                <button type="button" @click="open = ! open" class="inline-flex items-center gap-2 rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-800 shadow-sm">
                    {{ __('Inventory') }}
                    <span aria-hidden="true">v</span>
                </button>
                <div x-show="open" x-cloak @click.outside="open = false" class="absolute right-0 z-20 mt-2 w-44 overflow-hidden rounded-md border border-gray-200 bg-white shadow-lg">
                    <a href="{{ route('inventory.index') }}" class="block px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">{{ __('Inventory') }}</a>
                    <a href="{{ route('inventory.ledger') }}" class="block px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">{{ __('Ledger') }}</a>
                    <a href="{{ route('inventory.low-stock') }}" class="block px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">{{ __('Low Stock') }}</a>
                    <a href="{{ route('inventory.expiry') }}" class="block px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">{{ __('Expiry') }}</a>
                </div>
            </div>
        </div>
    </x-slot>
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4">
            <div class="overflow-hidden rounded-lg border bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] table-fixed divide-y text-sm">
                        <colgroup>
                            <col class="w-[34%]">
                            <col class="w-[28%]">
                            <col class="w-[14%]">
                            <col class="w-[24%]">
                        </colgroup>
                        <thead class="bg-gray-50 text-left">
                            <tr>
                                <th class="px-4 py-3">Product</th>
                                <th class="px-4 py-3">Warehouse</th>
                                <th class="px-4 py-3 text-right">Qty</th>
                                <th class="px-4 py-3 text-right">Add qty</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach($stock as $row)
                                <tr>
                                    <td class="px-4 py-3 font-semibold">{{ $row->product?->name }}</td>
                                    <td class="px-4 py-3">{{ $row->warehouse?->name }}</td>
                                    <td class="px-4 py-3 text-right">{{ number_format($row->quantity, 0) }}</td>
                                    <td class="px-4 py-3">
                                        @can('inventory.adjust')
                                            <form method="POST" action="{{ route('inventory.adjust.store') }}" class="flex justify-end gap-2">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $row->product_id }}">
                                                <input type="hidden" name="warehouse_id" value="{{ $row->warehouse_id }}">
                                                <input type="hidden" name="direction" value="in">
                                                <input type="hidden" name="unit_cost" value="{{ $row->product?->cost_price ?? 0 }}">
                                                <input name="quantity" type="number" min="1" step="1" class="w-24 rounded-md border-gray-300 text-sm" placeholder="Qty">
                                                <button class="rounded-md bg-gray-900 px-3 py-2 text-xs font-semibold text-white">Add</button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-4">{{ $stock->links() }}</div>
        </div>
    </div>
</x-app-layout>
