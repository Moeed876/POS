<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-900">Receipt {{ $sale->invoice_no }}</h2>
            <button onclick="window.print()" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white print:hidden">Print</button>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-sm rounded-lg border border-gray-200 bg-white p-5 text-sm shadow-sm print:border-0 print:shadow-none">
            <div class="text-center">
                <h3 class="font-bold text-gray-900">{{ auth()->user()->business?->name }}</h3>
                <p class="text-xs text-gray-500">{{ $sale->sale_date->format('Y-m-d H:i') }}</p>
                <p class="text-xs text-gray-500">{{ $sale->customer?->name ?? 'Walk-in customer' }}</p>
            </div>
            <div class="mt-4 divide-y divide-gray-100">
                @foreach ($sale->items as $item)
                    <div class="py-2">
                        <div class="font-medium text-gray-900">{{ $item->product?->name }}</div>
                        <div class="flex justify-between text-xs text-gray-600">
                            <span>{{ number_format($item->quantity, 2) }} x {{ number_format($item->unit_price, 2) }}</span>
                            <span>{{ number_format($item->line_total, 2) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 space-y-1 border-t border-gray-200 pt-3">
                <div class="flex justify-between"><span>Subtotal</span><span>{{ number_format($sale->subtotal, 2) }}</span></div>
                <div class="flex justify-between"><span>Tax</span><span>{{ number_format($sale->tax_total, 2) }}</span></div>
                <div class="flex justify-between"><span>Discount</span><span>{{ number_format($sale->discount_total, 2) }}</span></div>
                <div class="flex justify-between text-base font-bold"><span>Total</span><span>{{ number_format($sale->grand_total, 2) }}</span></div>
            </div>
            @if ($sale->status === 'held')
                <form method="POST" action="{{ route('sales.pay-held', $sale) }}" class="mt-5 grid gap-2 print:hidden">
                    @csrf
                    <select name="payment_method" class="rounded-md border-gray-300 text-sm">
                        @foreach (['cash', 'card', 'bank', 'mobile_wallet', 'credit'] as $method)
                            <option value="{{ $method }}">{{ ucwords(str_replace('_', ' ', $method)) }}</option>
                        @endforeach
                    </select>
                    <input name="amount" type="number" min="0.01" step="0.01" value="{{ number_format($sale->grand_total, 2, '.', '') }}" class="rounded-md border-gray-300 text-sm">
                    <button class="w-full rounded-md bg-emerald-700 px-3 py-2 text-sm font-semibold text-white">Pay Held Sale</button>
                </form>
            @endif
            @can('sales.return')
                @if ($sale->status === 'finalized')
                    <form method="POST" action="{{ route('sales.return', $sale) }}" class="mt-5 print:hidden">
                        @csrf
                        <button class="w-full rounded-md border border-red-300 px-3 py-2 text-sm font-semibold text-red-700">Return / Refund</button>
                    </form>
                @endif
            @endcan
        </div>
    </div>
</x-app-layout>
