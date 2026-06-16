<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-900">Units</h2></x-slot>
    <div class="py-8"><div class="mx-auto max-w-6xl px-4">
        <form method="POST" action="{{ route('units.store') }}" class="mb-5 grid gap-3 rounded-lg border bg-white p-4 md:grid-cols-5">@csrf
            <x-text-input name="name" placeholder="Unit name" required/><x-text-input name="short_name" placeholder="Short name" required/>
            <select name="base_unit_id" class="rounded-md border-gray-300"><option value="">Base unit</option>@foreach($baseUnits as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select>
            <x-text-input type="number" step="0.000001" name="conversion_factor" value="1" required/><x-primary-button>Add Unit</x-primary-button>
        </form>
        <div class="rounded-lg border bg-white shadow-sm">@foreach($units as $unit)<div class="grid gap-3 border-b px-4 py-3 md:grid-cols-5"><form method="POST" action="{{ route('units.update',$unit) }}" class="contents">@csrf @method('PUT')<x-text-input name="name" :value="$unit->name"/><x-text-input name="short_name" :value="$unit->short_name"/><div class="text-sm text-gray-500">Base #{{ $unit->base_unit_id ?: '-' }}</div><x-text-input type="number" step="0.000001" name="conversion_factor" :value="$unit->conversion_factor"/><button class="font-semibold">Save</button></form></div>@endforeach</div>
        <div class="mt-4">{{ $units->links() }}</div>
    </div></div>
</x-app-layout>
