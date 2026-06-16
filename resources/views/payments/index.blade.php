<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-900">Payments</h2></x-slot>
    <div class="py-8">
        <div class="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-[360px_1fr] lg:px-8">
            <form method="POST" action="{{ route('payments.store') }}" class="rounded-lg border bg-white p-5 shadow-sm">
                @csrf
                <h3 class="font-semibold text-gray-900">Record payment</h3>
                <div class="mt-4 space-y-3">
                    <select name="direction" class="w-full rounded-md border-gray-300 text-sm"><option value="received">Customer payment</option><option value="paid">Supplier payment</option></select>
                    <select name="customer_id" class="w-full rounded-md border-gray-300 text-sm"><option value="">No customer</option>@foreach($customers as $customer)<option value="{{ $customer->id }}">{{ $customer->name }}</option>@endforeach</select>
                    <select name="supplier_id" class="w-full rounded-md border-gray-300 text-sm"><option value="">No supplier</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach</select>
                    <select name="method" class="w-full rounded-md border-gray-300 text-sm">@foreach(['cash','card','bank','mobile_wallet','credit'] as $method)<option value="{{ $method }}">{{ ucwords(str_replace('_',' ',$method)) }}</option>@endforeach</select>
                    <x-text-input name="amount" type="number" step="0.01" min="0.01" placeholder="Amount" class="w-full" required />
                    <x-text-input name="paid_at" type="date" :value="now()->toDateString()" class="w-full" required />
                    <textarea name="notes" rows="2" placeholder="Notes" class="w-full rounded-md border-gray-300 text-sm"></textarea>
                    <x-primary-button class="w-full justify-center">Save Payment</x-primary-button>
                </div>
            </form>
            <div class="overflow-hidden rounded-lg border bg-white shadow-sm">
                <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] table-fixed divide-y text-sm">
                    <colgroup>
                        <col class="w-[18%]">
                        <col class="w-[30%]">
                        <col class="w-[16%]">
                        <col class="w-[20%]">
                        <col class="w-[16%]">
                    </colgroup>
                    <thead class="bg-gray-50 text-left"><tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Party</th><th class="px-4 py-3">Direction</th><th class="px-4 py-3">Method</th><th class="px-4 py-3 text-right">Amount</th></tr></thead>
                    <tbody class="divide-y">@foreach($payments as $payment)<tr><td class="px-4 py-3">{{ $payment->paid_at?->format('Y-m-d') }}</td><td class="px-4 py-3">{{ $payment->customer?->name ?? $payment->supplier?->name ?? '-' }}</td><td class="px-4 py-3">{{ ucfirst($payment->direction) }}</td><td class="px-4 py-3">{{ ucwords(str_replace('_',' ',$payment->method)) }}</td><td class="px-4 py-3 text-right font-semibold">{{ number_format($payment->amount, 2) }}</td></tr>@endforeach</tbody>
                </table>
                </div>
                <div class="p-4">{{ $payments->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
