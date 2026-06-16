<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-900">Taxes and Discounts</h2></x-slot>
    <div class="py-8">
        <div class="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-[360px_1fr] lg:px-8">
            <form method="POST" action="{{ route('taxes.store') }}" class="rounded-lg border bg-white p-5 shadow-sm">
                @csrf
                <h3 class="font-semibold text-gray-900">New tax</h3>
                <div class="mt-4 space-y-3">
                    <x-text-input name="name" placeholder="Tax name" class="w-full" required />
                    <x-text-input name="rate" type="number" step="0.0001" min="0" placeholder="Rate %" class="w-full" required />
                    <select name="type" class="w-full rounded-md border-gray-300 text-sm shadow-sm"><option value="exclusive">Exclusive</option><option value="inclusive">Inclusive</option></select>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked class="rounded border-gray-300"> Active</label>
                    <x-primary-button class="w-full justify-center">Save Tax</x-primary-button>
                </div>
            </form>
            <div class="overflow-hidden rounded-lg border bg-white shadow-sm">
                <div class="overflow-x-auto">
                <table class="min-w-[760px] divide-y text-sm">
                    <thead class="bg-gray-50 text-left"><tr><th class="px-4 py-3">Name</th><th>Rate</th><th>Type</th><th>Status</th><th></th></tr></thead>
                    <tbody class="divide-y">
                        @foreach ($taxes as $tax)
                            <tr>
                                <form method="POST" action="{{ route('taxes.update', $tax) }}">
                                    @csrf @method('PUT')
                                    <td class="px-4 py-3"><x-text-input name="name" :value="$tax->name" class="w-44" /></td>
                                    <td><x-text-input name="rate" type="number" step="0.0001" :value="$tax->rate" class="w-24" /></td>
                                    <td><select name="type" class="rounded-md border-gray-300 text-sm"><option value="exclusive" @selected($tax->type === 'exclusive')>Exclusive</option><option value="inclusive" @selected($tax->type === 'inclusive')>Inclusive</option></select></td>
                                    <td><input type="checkbox" name="is_active" value="1" @checked($tax->is_active) class="rounded border-gray-300"></td>
                                    <td class="space-x-2"><button class="font-semibold">Save</button>
                                </form>
                                <form method="POST" action="{{ route('taxes.destroy', $tax) }}" class="inline">@csrf @method('DELETE')<button class="text-red-700">Delete</button></form></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
