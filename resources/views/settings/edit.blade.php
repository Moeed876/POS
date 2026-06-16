<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-900">Settings</h2></x-slot>
    <div class="py-8">
        <form method="POST" action="{{ route('settings.update') }}" class="mx-auto max-w-4xl rounded-lg border bg-white p-6 shadow-sm">
            @csrf @method('PATCH')
            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <x-input-label for="barcode_symbology" value="Barcode symbology" />
                    <x-text-input id="barcode_symbology" name="barcode_symbology" class="mt-1 w-full" :value="data_get($barcode, 'symbology', 'CODE128')" required />
                </div>
                <div>
                    <x-input-label for="default_payment_method" value="Default payment method" />
                    <select id="default_payment_method" name="default_payment_method" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm">
                        @foreach (['cash', 'card', 'bank', 'mobile_wallet', 'credit'] as $method)
                            <option value="{{ $method }}" @selected(data_get($pos, 'default_payment_method', 'cash') === $method)>{{ ucwords(str_replace('_', ' ', $method)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="pos_layout" value="POS layout" />
                    <select id="pos_layout" name="pos_layout" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm">
                        <option value="grid" @selected(data_get($pos, 'layout', 'grid') === 'grid')>Grid</option>
                        <option value="compact" @selected(data_get($pos, 'layout') === 'compact')>Compact</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="default_tax_type" value="Default tax type" />
                    <select id="default_tax_type" name="default_tax_type" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm">
                        <option value="exclusive" @selected(data_get($tax, 'default_type', 'exclusive') === 'exclusive')>Exclusive</option>
                        <option value="inclusive" @selected(data_get($tax, 'default_type') === 'inclusive')>Inclusive</option>
                    </select>
                </div>
            </div>
            <div class="mt-6 flex justify-end"><x-primary-button>Save Settings</x-primary-button></div>
        </form>
    </div>
</x-app-layout>
