<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                {{ __('Dashboard') }}
            </h2>
            <a href="{{ route('pos.index') }}" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-gray-800">
                Open POS
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Today sales</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900">{{ number_format($todaySales, 2) }}</p>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Today purchases</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900">{{ number_format($todayPurchases, 2) }}</p>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Today profit</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900">{{ number_format($todayProfit - $todayExpenses, 2) }}</p>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Due payments</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900">{{ number_format($duePayments, 2) }}</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Stock value</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900">{{ number_format($stockValue, 2) }}</p>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Low stock count</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900">{{ number_format($lowStockCount) }}</p>
                </div>
                @foreach ($paymentMethods->take(2) as $method)
                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-gray-500">{{ ucwords(str_replace('_', ' ', $method->method)) }} received</p>
                        <p class="mt-2 text-2xl font-semibold text-gray-900">{{ number_format($method->total, 2) }}</p>
                    </div>
                @endforeach
            </div>

            <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-5 py-4">
                    <h3 class="text-base font-semibold text-gray-900">Recent sales</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-5 py-3">Invoice</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Payment</th>
                                <th class="px-5 py-3 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($recentSales as $sale)
                                <tr>
                                    <td class="px-5 py-3 font-medium text-gray-900">{{ $sale->invoice_no }}</td>
                                    <td class="px-5 py-3 text-gray-600">{{ ucfirst($sale->status) }}</td>
                                    <td class="px-5 py-3 text-gray-600">{{ ucfirst($sale->payment_status) }}</td>
                                    <td class="px-5 py-3 text-right font-semibold text-gray-900">{{ number_format($sale->grand_total, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-gray-500">No sales yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
