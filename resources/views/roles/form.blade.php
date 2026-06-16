<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-900">{{ $role ? 'Edit Role' : 'New Custom Role' }}</h2>
            <p class="mt-1 text-sm text-gray-500">Assign only the permissions this role needs.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ $role ? route('roles.update', $role) : route('roles.store') }}" class="space-y-6">
                @csrf
                @if ($role)
                    @method('PUT')
                @endif

                <section class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="max-w-xl">
                        <x-input-label for="display_name" value="Role name" />
                        <x-text-input
                            id="display_name"
                            name="display_name"
                            class="mt-1 block w-full"
                            :value="old('display_name', $role?->display_name ?: ($role?->is_system ? $role?->name : null))"
                            :disabled="$role?->is_system && ! auth()->user()->is_super_admin"
                            required
                        />
                        <x-input-error class="mt-2" :messages="$errors->get('display_name')" />
                        @if ($role?->is_system)
                            <p class="mt-2 text-sm text-gray-500">System role names are protected.</p>
                        @endif
                    </div>
                </section>

                <section class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <h3 class="text-base font-semibold text-gray-900">Permissions</h3>
                    <div class="mt-5 grid gap-5 lg:grid-cols-2">
                        @foreach ($permissionGroups as $group => $permissions)
                            <div class="rounded-lg border border-gray-200 p-4">
                                <h4 class="text-sm font-semibold uppercase tracking-wide text-gray-500">{{ $group }}</h4>
                                <div class="mt-3 grid gap-2">
                                    @foreach ($permissions as $permission)
                                        <label class="flex items-center gap-3 text-sm text-gray-700">
                                            <input
                                                type="checkbox"
                                                name="permissions[]"
                                                value="{{ $permission->name }}"
                                                class="rounded border-gray-300 text-gray-900 focus:ring-gray-900"
                                                @checked(collect(old('permissions', $selectedPermissions->all()))->contains($permission->name))
                                            >
                                            <span>{{ $permission->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <x-input-error class="mt-4" :messages="$errors->get('permissions')" />
                </section>

                <div class="flex items-center justify-between">
                    <a href="{{ route('roles.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-900">Back</a>
                    <div class="flex items-center gap-3">
                        @if ($role && ! $role->is_system)
                            <button form="delete-role" type="submit" class="rounded-md border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">
                                Delete
                            </button>
                        @endif
                        <x-primary-button>Save Role</x-primary-button>
                    </div>
                </div>
            </form>

            @if ($role && ! $role->is_system)
                <form id="delete-role" method="POST" action="{{ route('roles.destroy', $role) }}" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
