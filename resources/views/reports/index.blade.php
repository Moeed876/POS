<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold text-gray-900">Reports</h2>
            <form method="GET" class="flex flex-wrap gap-2">
                <input name="from" value="{{ request('from') }}" type="date" class="rounded-md border-gray-300 text-sm">
                <input name="to" value="{{ request('to') }}" type="date" class="rounded-md border-gray-300 text-sm">
                <button class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white">Filter</button>
            </form>
        </div>
    </x-slot>
    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg border bg-white p-5 shadow-sm"><p class="text-sm text-gray-500">Sales</p><p class="mt-2 text-2xl font-semibold">{{ number_format($salesTotal, 2) }}</p></div>
                <div class="rounded-lg border bg-white p-5 shadow-sm"><p class="text-sm text-gray-500">Purchases</p><p class="mt-2 text-2xl font-semibold">{{ number_format($purchaseTotal, 2) }}</p></div>
                <div class="rounded-lg border bg-white p-5 shadow-sm"><p class="text-sm text-gray-500">Expenses</p><p class="mt-2 text-2xl font-semibold">{{ number_format($expenseTotal, 2) }}</p></div>
                <div class="rounded-lg border bg-white p-5 shadow-sm"><p class="text-sm text-gray-500">Profit</p><p class="mt-2 text-2xl font-semibold">{{ number_format($profit - $expenseTotal, 2) }}</p></div>
            </div>
            <div class="grid gap-6 lg:grid-cols-2">
                <section class="rounded-lg border bg-white p-5 shadow-sm"><h3 class="font-semibold text-gray-900">Best-selling products</h3><div class="mt-3 divide-y">@foreach($bestSellers as $item)<div class="flex justify-between py-2 text-sm"><span>{{ $item->product?->name }}</span><span>{{ number_format($item->qty, 2) }}</span></div>@endforeach</div></section>
                <section class="rounded-lg border bg-white p-5 shadow-sm"><h3 class="font-semibold text-gray-900">Payment methods</h3><div class="mt-3 divide-y">@foreach($paymentMethods as $method)<div class="flex justify-between py-2 text-sm"><span>{{ ucwords(str_replace('_',' ',$method->method)) }} {{ $method->direction }}</span><span>{{ number_format($method->total, 2) }}</span></div>@endforeach</div></section>
                <section class="rounded-lg border bg-white p-5 shadow-sm"><h3 class="font-semibold text-gray-900">Customer due</h3><div class="mt-3 divide-y">@foreach($customerDue as $customer)<div class="flex justify-between py-2 text-sm"><span>{{ $customer->name }}</span><span>{{ number_format($customer->opening_balance + ($customer->sales_sum_grand_total ?? 0) - ($customer->payments_received_sum ?? 0), 2) }}</span></div>@endforeach</div></section>
                <section class="rounded-lg border bg-white p-5 shadow-sm"><h3 class="font-semibold text-gray-900">Supplier due</h3><div class="mt-3 divide-y">@foreach($supplierDue as $supplier)<div class="flex justify-between py-2 text-sm"><span>{{ $supplier->name }}</span><span>{{ number_format($supplier->opening_balance + ($supplier->purchases_sum_grand_total ?? 0) - ($supplier->payments_paid_sum ?? 0), 2) }}</span></div>@endforeach</div></section>
            </div>
        </div>
    </div>
</x-app-layout>
