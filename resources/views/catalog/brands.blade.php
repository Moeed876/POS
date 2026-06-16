<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-900">Brands</h2></x-slot>
    <div class="py-8"><div class="mx-auto max-w-5xl px-4">
        <form method="POST" action="{{ route('brands.store') }}" class="mb-5 grid gap-3 rounded-lg border bg-white p-4 md:grid-cols-[1fr_auto]">@csrf<x-text-input name="name" placeholder="Brand name" required/><x-primary-button>Add Brand</x-primary-button></form>
        <div class="rounded-lg border bg-white shadow-sm">@foreach($brands as $brand)<div class="flex items-center justify-between border-b px-4 py-3"><form method="POST" action="{{ route('brands.update',$brand) }}" class="flex flex-1 gap-3">@csrf @method('PUT')<x-text-input name="name" :value="$brand->name" class="flex-1"/><button class="font-semibold">Save</button></form><form method="POST" action="{{ route('brands.destroy',$brand) }}">@csrf @method('DELETE')<button class="ml-3 text-sm text-red-700">Delete</button></form></div>@endforeach</div>
        <div class="mt-4">{{ $brands->links() }}</div>
    </div></div>
</x-app-layout>
