<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-900">Cash Register</h2></x-slot>
    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="grid gap-4 md:grid-cols-3">
                <div class="rounded-lg border bg-white p-5 shadow-sm"><p class="text-sm text-gray-500">Today cash</p><p class="mt-2 text-2xl font-semibold">{{ number_format($todayCash, 2) }}</p></div>
                @foreach($methodTotals->take(2) as $total)
                    <div class="rounded-lg border bg-white p-5 shadow-sm"><p class="text-sm text-gray-500">{{ ucwords(str_replace('_',' ',$total->method)) }} {{ $total->direction }}</p><p class="mt-2 text-2xl font-semibold">{{ number_format($total->total, 2) }}</p></div>
                @endforeach
            </div>
            <div class="rounded-lg border bg-white p-5 shadow-sm">
                @if($openRegister)
                    <form method="POST" action="{{ route('cash-registers.close', $openRegister) }}" class="flex flex-wrap items-end gap-3">
                        @csrf @method('PATCH')
                        <div><x-input-label for="closing_cash" value="Closing cash" /><x-text-input id="closing_cash" name="closing_cash" type="number" step="0.01" min="0" required /></div>
                        <x-primary-button>Close Register</x-primary-button>
                    </form>
                @else
                    <form method="POST" action="{{ route('cash-registers.open') }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <div><x-input-label for="opening_cash" value="Opening cash" /><x-text-input id="opening_cash" name="opening_cash" type="number" step="0.01" min="0" required /></div>
                        <x-primary-button>Open Register</x-primary-button>
                    </form>
                @endif
            </div>
            <div class="overflow-hidden rounded-lg border bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-[820px] divide-y text-sm"><thead class="bg-gray-50 text-left"><tr><th class="px-4 py-3">User</th><th>Branch</th><th>Opened</th><th>Closed</th><th class="text-right">Opening</th><th class="text-right">Closing</th></tr></thead><tbody class="divide-y">@foreach($registers as $register)<tr><td class="px-4 py-3">{{ $register->user?->name }}</td><td>{{ $register->branch?->name }}</td><td>{{ $register->opened_at?->format('Y-m-d H:i') }}</td><td>{{ $register->closed_at?->format('Y-m-d H:i') ?? 'Open' }}</td><td class="text-right">{{ number_format($register->opening_cash, 2) }}</td><td class="text-right">{{ $register->closing_cash === null ? '-' : number_format($register->closing_cash, 2) }}</td></tr>@endforeach</tbody></table>
                </div>
                <div class="p-4">{{ $registers->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
