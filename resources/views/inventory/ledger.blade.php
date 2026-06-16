<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-900">{{ __('Stock Movement Ledger') }}</h2></x-slot>
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4">
            <div class="overflow-hidden rounded-lg border bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[980px] table-fixed divide-y text-sm">
                        <colgroup>
                            <col class="w-[18%]">
                            <col class="w-[20%]">
                            <col class="w-[18%]">
                            <col class="w-[13%]">
                            <col class="w-[11%]">
                            <col class="w-[9%]">
                            <col class="w-[9%]">
                            <col class="w-[11%]">
                        </colgroup>
                        <thead class="bg-gray-50 text-left">
                            <tr>
                                <th class="px-4 py-3">{{ __('Date') }}</th>
                                <th class="px-4 py-3">{{ __('Product') }}</th>
                                <th class="px-4 py-3">{{ __('Warehouse') }}</th>
                                <th class="px-4 py-3">{{ __('Batch') }}</th>
                                <th class="px-4 py-3">{{ __('Direction') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Qty') }}</th>
                                <th class="px-4 py-3">{{ __('Ref') }}</th>
                                <th class="px-4 py-3 text-right">Profit / Loss</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach($movements as $m)
                                <tr>
                                    <td class="px-4 py-3">{{ $m->created_at?->format('Y-m-d H:i:s') }}</td>
                                    <td class="px-4 py-3">{{ $m->product?->name }}</td>
                                    <td class="px-4 py-3">{{ $m->warehouse?->name }}</td>
                                    <td class="px-4 py-3">{{ $m->batch?->batch_no ?? '-' }}</td>
                                    <td class="px-4 py-3">{{ ucfirst($m->direction) }}</td>
                                    <td class="px-4 py-3 text-right">{{ number_format($m->quantity, 0) }}</td>
                                    <td class="px-4 py-3">{{ class_basename($m->reference_type) ?: '-' }}</td>
                                    <td class="px-4 py-3 text-right">
                                        @php($profitLoss = str_contains((string) $m->reference_type, 'Sale') && $m->direction === 'out' ? (($m->product?->sale_price ?? 0) - $m->unit_cost) * $m->quantity : 0)
                                        {{ number_format($profitLoss, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-4">{{ $movements->links() }}</div>
        </div>
    </div>
</x-app-layout>
