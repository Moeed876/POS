<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-900">Suppliers</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('suppliers.store') }}" class="mb-5 grid gap-3 rounded-lg border bg-white p-4 md:grid-cols-5">
                @csrf
                <x-text-input name="name" placeholder="Name" required />
                <x-text-input name="phone" placeholder="Phone" />
                <x-text-input name="email" placeholder="Email" />
                <x-text-input name="opening_balance" type="number" step="0.01" placeholder="Opening balance" />
                <x-primary-button class="justify-center">Add</x-primary-button>
            </form>

            <div class="overflow-hidden rounded-lg border bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-[900px] divide-y text-sm">
                        <thead class="bg-gray-50 text-left">
                            <tr>
                                <th class="px-4 py-3">Name</th>
                                <th class="px-4 py-3">Phone</th>
                                <th class="px-4 py-3 text-right">Purchases</th>
                                <th class="px-4 py-3 text-right">Payments</th>
                                <th class="px-4 py-3 text-right">Balance</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($suppliers as $supplier)
                                @php($purchasesTotal = $supplier->purchases()->sum('grand_total'))
                                @php($paidTotal = $supplier->payments()->where('direction', 'paid')->sum('amount'))
                                @php($updateForm = 'supplier-update-'.$supplier->id)
                                @php($deleteForm = 'supplier-delete-'.$supplier->id)
                                <tr>
                                    <td class="px-4 py-3">
                                        <form id="{{ $updateForm }}" method="POST" action="{{ route('suppliers.update', $supplier) }}">
                                            @csrf
                                            @method('PUT')
                                        </form>
                                        <x-text-input form="{{ $updateForm }}" name="name" :value="$supplier->name" class="w-48" />
                                    </td>
                                    <td class="px-4 py-3"><x-text-input form="{{ $updateForm }}" name="phone" :value="$supplier->phone" class="w-36" /></td>
                                    <td class="px-4 py-3 text-right">{{ number_format($purchasesTotal, 2) }}</td>
                                    <td class="px-4 py-3 text-right">{{ number_format($paidTotal, 2) }}</td>
                                    <td class="px-4 py-3 text-right">{{ number_format($supplier->opening_balance + $purchasesTotal - $paidTotal, 2) }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <form id="{{ $deleteForm }}" method="POST" action="{{ route('suppliers.destroy', $supplier) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                        <button form="{{ $deleteForm }}" class="text-red-700">Delete</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">No suppliers found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-4">{{ $suppliers->links() }}</div>
        </div>
    </div>
</x-app-layout>
