<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-900">Categories</h2></x-slot>
    <div class="py-8"><div class="mx-auto max-w-5xl px-4">
        <form method="POST" action="{{ route('categories.store') }}" class="mb-5 grid gap-3 rounded-lg border bg-white p-4 md:grid-cols-[1fr_auto]">@csrf<x-text-input name="name" placeholder="Category name" required/><x-primary-button>Add Category</x-primary-button></form>
        <div class="rounded-lg border bg-white shadow-sm">@foreach($categories as $category)<div class="flex items-center justify-between border-b px-4 py-3"><form method="POST" action="{{ route('categories.update',$category) }}" class="flex flex-1 gap-3">@csrf @method('PUT')<x-text-input name="name" :value="$category->name" class="flex-1"/><button class="font-semibold">Save</button></form><form method="POST" action="{{ route('categories.destroy',$category) }}">@csrf @method('DELETE')<button class="ml-3 text-sm text-red-700">Delete</button></form></div>@endforeach</div>
        <div class="mt-4">{{ $categories->links() }}</div>
    </div></div>
</x-app-layout>
