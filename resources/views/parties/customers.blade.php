<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-900">Customers</h2></x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('customers.store') }}" class="mb-5 grid gap-3 rounded-lg border bg-white p-4 md:grid-cols-5">
                @csrf
                <x-text-input name="name" placeholder="Name" required />
                <x-text-input name="phone" placeholder="Phone" />
                <x-text-input name="email" placeholder="Email" />
                <x-text-input name="credit_limit" type="number" step="0.01" placeholder="Credit limit" />
                <x-primary-button class="justify-center">Add</x-primary-button>
            </form>

            <div class="overflow-hidden rounded-lg border bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-[900px] divide-y text-sm">
                        <thead class="bg-gray-50 text-left">
                            <tr>
                                <th class="px-4 py-3">Name</th>
                                <th class="px-4 py-3">Phone</th>
                                <th class="px-4 py-3">Credit</th>
                                <th class="px-4 py-3 text-right">Sales</th>
                                <th class="px-4 py-3 text-right">Payments</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($customers as $customer)
                                @php($updateForm = 'customer-update-'.$customer->id)
                                @php($deleteForm = 'customer-delete-'.$customer->id)
                                <tr>
                                    <td class="px-4 py-3">
                                        <form id="{{ $updateForm }}" method="POST" action="{{ route('customers.update', $customer) }}">
                                            @csrf
                                            @method('PUT')
                                        </form>
                                        <x-text-input form="{{ $updateForm }}" name="name" :value="$customer->name" class="w-48" />
                                    </td>
                                    <td class="px-4 py-3"><x-text-input form="{{ $updateForm }}" name="phone" :value="$customer->phone" class="w-36" /></td>
                                    <td class="px-4 py-3"><x-text-input form="{{ $updateForm }}" name="credit_limit" type="number" step="0.01" :value="$customer->credit_limit" class="w-32" /></td>
                                    <td class="px-4 py-3 text-right">{{ number_format($customer->sales_total ?? 0, 2) }}</td>
                                    <td class="px-4 py-3 text-right">{{ number_format($customer->payments_received_total ?? 0, 2) }}</td>
                                    <td class="px-4 py-3 text-right">
                                        @if (! $customer->is_walk_in)
                                            <form id="{{ $deleteForm }}" method="POST" action="{{ route('customers.destroy', $customer) }}" class="inline">
                                                @csrf
                                                @method('DELETE')
                                            </form>
                                            <button form="{{ $deleteForm }}" class="text-red-700">Delete</button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">No customers found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-4">{{ $customers->links() }}</div>
        </div>
    </div>
</x-app-layout>
