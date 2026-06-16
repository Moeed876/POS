<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-900">Business Setup</h2>
            <p class="mt-1 text-sm text-gray-500">Company profile, branches, warehouses, invoices, and admin security.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    Saved.
                </div>
            @endif

            <form method="POST" action="{{ route('business.update') }}" enctype="multipart/form-data" class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                @csrf
                @method('PATCH')

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <x-input-label for="name" value="Business name" />
                        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $business->name)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>
                    <div>
                        <x-input-label for="phone" value="Phone" />
                        <x-text-input id="phone" name="phone" class="mt-1 block w-full" :value="old('phone', $business->phone)" />
                        <x-input-error class="mt-2" :messages="$errors->get('phone')" />
                    </div>
                    <div class="md:col-span-2">
                        <x-input-label for="address" value="Address" />
                        <textarea id="address" name="address" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900">{{ old('address', $business->address) }}</textarea>
                        <x-input-error class="mt-2" :messages="$errors->get('address')" />
                    </div>
                    <div>
                        <x-input-label for="currency" value="Currency" />
                        <x-text-input id="currency" name="currency" class="mt-1 block w-full" :value="old('currency', $business->currency)" maxlength="8" required />
                    </div>
                    <div>
                        <x-input-label for="timezone" value="Timezone" />
                        <x-text-input id="timezone" name="timezone" class="mt-1 block w-full" :value="old('timezone', $business->timezone)" required />
                    </div>
                    <div>
                        <x-input-label for="invoice_prefix" value="Invoice prefix" />
                        <x-text-input id="invoice_prefix" name="invoice_prefix" class="mt-1 block w-full" :value="old('invoice_prefix', $business->invoice_settings['prefix'] ?? 'INV')" />
                    </div>
                    <div>
                        <x-input-label for="thermal_width" value="Receipt format" />
                        <select id="thermal_width" name="thermal_width" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900">
                            @foreach (['80mm', '58mm', 'A4'] as $format)
                                <option value="{{ $format }}" @selected(old('thermal_width', $business->invoice_settings['thermal_width'] ?? '80mm') === $format)>{{ $format }}</option>
                            @endforeach
                        </select>
                    </div>
                    <input type="hidden" name="require_admin_2fa" value="0">
                </div>

                <div class="mt-6 flex justify-end">
                    <x-primary-button>Save Business</x-primary-button>
                </div>
            </form>

            <div class="grid gap-6 lg:grid-cols-2">
                <section class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <h3 class="text-base font-semibold text-gray-900">Branches</h3>
                    <form method="POST" action="{{ route('business.branches.store') }}" class="mt-4 grid gap-3">
                        @csrf
                        <x-text-input name="name" placeholder="Branch name" required />
                        <x-text-input name="phone" placeholder="Phone" />
                        <textarea name="address" rows="2" placeholder="Address" class="rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900"></textarea>
                        <x-primary-button class="justify-center">Add Branch</x-primary-button>
                    </form>
                    <div class="mt-5 divide-y divide-gray-100">
                        @foreach ($business->branches as $branch)
                            <div class="py-3 text-sm">
                                <div class="font-semibold text-gray-900">{{ $branch->name }}</div>
                                <div class="text-gray-500">{{ $branch->phone }} {{ $branch->address }}</div>
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <h3 class="text-base font-semibold text-gray-900">Warehouses</h3>
                    <form method="POST" action="{{ route('business.warehouses.store') }}" class="mt-4 grid gap-3">
                        @csrf
                        <x-text-input name="name" placeholder="Warehouse name" required />
                        <x-text-input name="code" placeholder="Code" />
                        <select name="branch_id" class="rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900">
                            <option value="">No branch</option>
                            @foreach ($business->branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </select>
                        <x-primary-button class="justify-center">Add Warehouse</x-primary-button>
                    </form>
                    <div class="mt-5 divide-y divide-gray-100">
                        @foreach ($business->warehouses as $warehouse)
                            <div class="py-3 text-sm">
                                <div class="font-semibold text-gray-900">{{ $warehouse->name }} <span class="text-gray-400">{{ $warehouse->code }}</span></div>
                                <div class="text-gray-500">{{ $warehouse->branch_id ? 'Linked to branch #'.$warehouse->branch_id : 'No branch linked' }}</div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
