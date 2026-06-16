<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold text-gray-900">Purchases</h2>
            <a class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white" href="{{ route('purchases.create') }}">New Purchase</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="overflow-hidden rounded-lg border bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-[900px] divide-y text-sm">
                        <thead class="bg-gray-50 text-left">
                            <tr>
                                <th class="px-4 py-3">Invoice</th>
                                <th class="px-4 py-3">Supplier</th>
                                <th class="px-4 py-3">Warehouse</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Payment</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($purchases as $purchase)
                                <tr>
                                    <td class="px-4 py-3 font-semibold">{{ $purchase->invoice_no }}</td>
                                    <td class="px-4 py-3">{{ $purchase->supplier?->name ?? '-' }}</td>
                                    <td class="px-4 py-3">{{ $purchase->warehouse?->name ?? '-' }}</td>
                                    <td class="px-4 py-3">{{ ucfirst($purchase->status) }}</td>
                                    <td class="px-4 py-3">{{ ucfirst($purchase->payment_status) }}</td>
                                    <td class="px-4 py-3 text-right">{{ number_format($purchase->grand_total, 2) }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('purchases.receipt', $purchase) }}" class="mr-3 text-sm font-semibold text-gray-900">Receipt</a>
                                        @if (in_array($purchase->status, ['received', 'partial'], true))
                                            <form method="POST" action="{{ route('purchases.return', $purchase) }}" class="inline">
                                                @csrf
                                                <button class="text-sm font-semibold text-red-700">Return</button>
                                            </form>
                                        @elseif ($purchase->status === 'cancelled')
                                            <span class="text-sm text-gray-400">Returned</span>
                                        @else
                                            <span class="text-sm text-gray-400">Not received</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">No purchases found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-4">{{ $purchases->links() }}</div>
        </div>
    </div>
</x-app-layout>
