<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold text-gray-900">{{ __('Sale Receipts') }}</h2>
            </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <form method="GET" class="mb-5 grid gap-3 rounded-lg border bg-white p-4 shadow-sm md:grid-cols-[1fr_repeat(4,150px)_auto]">
                <input name="q" value="{{ request('q') }}" class="rounded-md border-gray-300 text-sm" placeholder="{{ __('Invoice or customer') }}">
                <input name="date_from" value="{{ request('date_from') }}" type="date" class="rounded-md border-gray-300 text-sm" title="Date from">
                <input name="date_to" value="{{ request('date_to') }}" type="date" class="rounded-md border-gray-300 text-sm" title="Date to">
                <input name="time_from" value="{{ request('time_from') }}" type="time" class="rounded-md border-gray-300 text-sm" title="Time from">
                <input name="time_to" value="{{ request('time_to') }}" type="time" class="rounded-md border-gray-300 text-sm" title="Time to">
                <button class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white">{{ __('Search') }}</button>
            </form>

            <div class="overflow-hidden rounded-lg border bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[980px] table-fixed divide-y text-sm">
                        <colgroup>
                            <col class="w-[18%]">
                            <col class="w-[18%]">
                            <col class="w-[16%]">
                            <col class="w-[14%]">
                            <col class="w-[12%]">
                            <col class="w-[12%]">
                            <col class="w-[10%]">
                        </colgroup>
                        <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3">{{ __('Invoice') }}</th>
                                <th class="px-4 py-3">{{ __('Date') }}</th>
                                <th class="px-4 py-3">{{ __('Customer') }}</th>
                                <th class="px-4 py-3">{{ __('Warehouse') }}</th>
                                <th class="px-4 py-3">{{ __('Status') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Total') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($sales as $sale)
                                <tr>
                                    <td class="px-4 py-3 font-semibold">{{ $sale->invoice_no }}</td>
                                    <td class="px-4 py-3">{{ $sale->sale_date?->format('Y-m-d H:i:s') }}</td>
                                    <td class="px-4 py-3">{{ $sale->customer?->name ?? __('Walk-in customer') }}</td>
                                    <td class="px-4 py-3">{{ $sale->warehouse?->name ?? '-' }}</td>
                                    <td class="px-4 py-3">{{ ucfirst($sale->status) }} / {{ ucfirst($sale->payment_status) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ number_format($sale->grand_total, 2) }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('sales.receipt', $sale) }}" class="font-semibold text-gray-900">{{ __('View') }}</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">{{ __('No receipts found.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4">{{ $sales->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
