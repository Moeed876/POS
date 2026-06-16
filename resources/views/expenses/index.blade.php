<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-900">Expenses</h2></x-slot>
    <div class="py-8">
        <div class="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-[360px_1fr] lg:px-8">
            <div class="space-y-4" x-data="{ categoryOpen: false }">
                <form method="POST" action="{{ route('expenses.store') }}" class="rounded-lg border bg-white p-5 shadow-sm">
                    @csrf
                    <h3 class="font-semibold text-gray-900">New expense</h3>
                    <div class="mt-4 space-y-3">
                        <div class="grid grid-cols-[1fr_42px] gap-2">
                            <select name="expense_category_id" class="w-full rounded-md border-gray-300 text-sm"><option value="">No category</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
                            <button type="button" @click="categoryOpen = true" class="rounded-md border border-gray-300 bg-white text-lg font-bold">+</button>
                        </div>
                        <x-text-input name="reference_no" placeholder="Reference" class="w-full" />
                        <x-text-input name="amount" type="number" step="0.01" min="0.01" placeholder="Amount" class="w-full" required />
                        <x-text-input name="expense_date" type="date" :value="now()->toDateString()" class="w-full" required />
                        <textarea name="notes" rows="2" placeholder="Notes" class="w-full rounded-md border-gray-300 text-sm"></textarea>
                        <x-primary-button class="w-full justify-center">Save Expense</x-primary-button>
                    </div>
                </form>
                <div x-show="categoryOpen" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-gray-900/40 p-4">
                    <form method="POST" action="{{ route('expense-categories.store') }}" class="w-full max-w-sm rounded-lg bg-white p-5 shadow-xl">
                        @csrf
                        <h3 class="font-semibold text-gray-900">Add expense category</h3>
                        <x-text-input name="name" placeholder="Category" class="mt-4 w-full" required />
                        <div class="mt-4 flex justify-end gap-2">
                            <button type="button" @click="categoryOpen = false" class="rounded-md border px-4 py-2 text-sm font-semibold">Cancel</button>
                            <x-primary-button>Save</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="overflow-hidden rounded-lg border bg-white shadow-sm">
                <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] table-fixed divide-y text-sm">
                    <colgroup>
                        <col class="w-[17%]">
                        <col class="w-[22%]">
                        <col class="w-[20%]">
                        <col class="w-[25%]">
                        <col class="w-[16%]">
                    </colgroup>
                    <thead class="bg-gray-50 text-left"><tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Category</th><th class="px-4 py-3">Reference</th><th class="px-4 py-3">Notes</th><th class="px-4 py-3 text-right">Amount</th></tr></thead>
                    <tbody class="divide-y">@foreach($expenses as $expense)<tr><td class="px-4 py-3">{{ $expense->expense_date?->format('Y-m-d') }}</td><td class="px-4 py-3">{{ $expense->category?->name ?? '-' }}</td><td class="px-4 py-3">{{ $expense->reference_no }}</td><td class="px-4 py-3">{{ $expense->notes }}</td><td class="px-4 py-3 text-right font-semibold">{{ number_format($expense->amount, 2) }}</td></tr>@endforeach</tbody>
                </table>
                </div>
                <div class="p-4">{{ $expenses->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
