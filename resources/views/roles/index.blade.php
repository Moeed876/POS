<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-900">Roles & Permissions</h2>
                <p class="mt-1 text-sm text-gray-500">Control access for every module and action in the POS.</p>
            </div>
            <a href="{{ route('roles.create') }}" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">
                New Custom Role
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-5 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    Saved.
                </div>
            @endif

            <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                <table class="min-w-[1050px] divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-5 py-3">Role</th>
                            <th class="px-5 py-3">Type</th>
                            <th class="px-5 py-3">Assigned users</th>
                            @if (auth()->user()->is_super_admin || auth()->user()->hasRole('Business Owner'))
                                <th class="px-5 py-3">Credentials</th>
                            @endif
                            <th class="px-5 py-3">Permissions</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @foreach ($roles as $role)
                            <tr>
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-gray-900">{{ $role->display_name ?: $role->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $role->name }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="rounded bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-700">
                                        {{ $role->is_system ? 'System' : 'Custom' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-gray-600">
                                    @forelse ($role->users as $user)
                                        <div>{{ $user->name }} <span class="text-xs text-gray-400">{{ $user->email }}</span></div>
                                    @empty
                                        <span class="text-xs text-gray-400">No users assigned</span>
                                    @endforelse
                                </td>
                                @if (auth()->user()->is_super_admin || auth()->user()->hasRole('Business Owner'))
                                    <td class="px-5 py-4 text-xs text-gray-500">
                                        Email shown. Passwords are encrypted and cannot be viewed.
                                    </td>
                                @endif
                                <td class="px-5 py-4 text-gray-600">
                                    {{ $role->permissions->count() }} permissions
                                </td>
                                <td class="px-5 py-4 text-right">
                                    @if (! $role->is_system || auth()->user()->is_super_admin)
                                        <a href="{{ route('roles.edit', $role) }}" class="font-semibold text-gray-900 hover:underline">Edit</a>
                                    @else
                                        <a href="{{ route('roles.edit', $role) }}" class="font-semibold text-gray-900 hover:underline">Edit</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
