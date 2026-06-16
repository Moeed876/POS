<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-900">Stock Adjustment & Transfer</h2></x-slot>
    <div class="py-8"><div class="mx-auto grid max-w-7xl gap-6 px-4 lg:grid-cols-2">
        <form method="POST" action="{{ route('inventory.adjust.store') }}" class="rounded-lg border bg-white p-6">@csrf<h3 class="font-semibold">Adjustment / Opening Stock</h3><div class="mt-4 grid gap-3">
            <select name="warehouse_id" class="rounded-md border-gray-300" required><option value="">Warehouse</option>@foreach($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select>
            <select name="product_id" class="rounded-md border-gray-300" required><option value="">Product</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
            <select name="direction" class="rounded-md border-gray-300"><option value="in">Increase</option><option value="out">Decrease</option></select>
            <x-text-input type="number" step="0.0001" name="quantity" placeholder="Quantity" required/><x-text-input type="number" step="0.0001" name="unit_cost" placeholder="Unit cost"/><x-text-input name="batch_no" placeholder="Batch/Lot"/><x-text-input type="date" name="expiry_date"/><textarea name="notes" class="rounded-md border-gray-300" placeholder="Notes"></textarea><x-primary-button>Save Adjustment</x-primary-button>
        </div></form>
        <form method="POST" action="{{ route('inventory.transfer.store') }}" class="rounded-lg border bg-white p-6">@csrf<h3 class="font-semibold">Transfer</h3><div class="mt-4 grid gap-3">
            <select name="from_warehouse_id" class="rounded-md border-gray-300" required><option value="">From warehouse</option>@foreach($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select>
            <select name="to_warehouse_id" class="rounded-md border-gray-300" required><option value="">To warehouse</option>@foreach($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select>
            <select name="product_id" class="rounded-md border-gray-300" required><option value="">Product</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
            <x-text-input type="number" step="0.0001" name="quantity" placeholder="Quantity" required/><x-primary-button>Transfer Stock</x-primary-button>
        </div></form>
    </div></div>
</x-app-layout>
