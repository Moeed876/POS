@php
    $links = [
        ['label' => __('Dashboard'), 'route' => 'dashboard', 'active' => 'dashboard', 'can' => 'dashboard.view'],
        ['label' => __('POS'), 'route' => 'pos.index', 'active' => 'pos.*', 'can' => 'sales.create'],
        ['label' => __('Products'), 'route' => 'products.index', 'active' => 'products.*', 'can' => 'products.view'],
        ['label' => __('Inventory'), 'route' => 'inventory.index', 'active' => 'inventory.*', 'can' => 'inventory.view'],
        ['label' => __('Purchases'), 'route' => 'purchases.index', 'active' => 'purchases.index', 'can' => 'purchases.view'],
        ['label' => __('Payments'), 'route' => 'payments.index', 'active' => 'payments.*', 'can' => 'payments.view'],
        ['label' => __('Expenses'), 'route' => 'expenses.index', 'active' => 'expenses.*', 'can' => 'expenses.view'],
        ['label' => __('Reports'), 'route' => 'reports.index', 'active' => 'reports.*', 'can' => 'reports.view'],
        ['label' => __('Taxes'), 'route' => 'taxes.index', 'active' => 'taxes.*', 'can' => 'settings.view'],
        ['label' => __('Suppliers'), 'route' => 'suppliers.index', 'active' => 'suppliers.*', 'can' => 'suppliers.view'],
        ['label' => __('Purchase Receipts'), 'route' => 'purchases.receipts', 'active' => 'purchases.receipts', 'can' => 'purchases.view'],
        ['label' => __('Customers'), 'route' => 'customers.index', 'active' => 'customers.*', 'can' => 'customers.view'],
        ['label' => __('Sale Receipts'), 'route' => 'sales.receipts', 'active' => 'sales.receipts', 'can' => 'sales.view'],
        ['label' => __('Business Setup'), 'route' => 'business.setup', 'active' => 'business.*', 'can' => 'settings.view'],
        ['label' => __('Roles & Permissions'), 'route' => 'roles.index', 'active' => 'roles.*', 'can' => 'roles.manage'],
        ['label' => __('Profile'), 'route' => 'profile.edit', 'active' => 'profile.*', 'can' => null],
        ['label' => __('Settings'), 'route' => 'settings.edit', 'active' => 'settings.*', 'can' => 'settings.view'],
    ];
@endphp

<aside class="fixed inset-y-0 left-0 z-40 hidden w-72 border-r border-gray-200 bg-white lg:block">
    <div class="flex h-full flex-col">
        <div class="border-b border-gray-200 px-6 py-5">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <x-application-logo class="h-9 w-auto fill-current text-gray-900" />
                <span class="text-lg font-semibold text-gray-900">{{ auth()->user()->business?->name ?? config('app.name') }}</span>
            </a>
        </div>

        <nav class="min-h-0 flex-1 space-y-1 overflow-y-auto px-4 py-5">
            @foreach ($links as $link)
                @if (! $link['can'] || auth()->user()->can($link['can']))
                    <a href="{{ route($link['route']) }}" class="block rounded-md px-3 py-2 text-sm font-medium {{ request()->routeIs($link['active']) ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100 hover:text-gray-900' }}">
                        {{ $link['label'] }}
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="border-t border-gray-200 p-4">
            <form method="POST" action="{{ route('language.update') }}" class="mb-3">
                @csrf
                <input type="hidden" name="redirect_to" value="{{ url()->current() }}">
                <label class="mb-1 block text-xs font-semibold uppercase text-gray-500">{{ __('Language') }}</label>
                <select name="locale" onchange="this.form.submit()" class="w-full rounded-md border-gray-300 text-sm shadow-sm">
                    @foreach (\App\Support\LanguageCatalog::all() as $code => $language)
                        <option value="{{ $code }}" @selected(app()->getLocale() === $code)>{{ __($language) }}</option>
                    @endforeach
                </select>
            </form>
            <div class="mb-3">
                <div class="text-sm font-semibold text-gray-900">{{ auth()->user()->name }}</div>
                <div class="truncate text-xs text-gray-500">{{ auth()->user()->email }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="w-full rounded-md border border-gray-300 px-3 py-2 text-left text-sm font-medium text-gray-700 hover:bg-gray-50">
                    {{ __('Log Out') }}
                </button>
            </form>
        </div>
    </div>
</aside>

<div x-data="{ open: false }" class="lg:hidden">
    <button type="button" @click="open = true" class="fixed left-4 top-4 z-50 rounded-md bg-gray-900 px-3 py-2 text-sm font-semibold text-white shadow">
        {{ __('Menu') }}
    </button>
    <div x-show="open" x-cloak class="fixed inset-0 z-50 bg-gray-900/50" @click="open = false"></div>
    <aside x-show="open" x-cloak class="fixed inset-y-0 left-0 z-50 w-72 bg-white shadow-xl">
        <div class="flex h-full flex-col">
            <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                <span class="font-semibold text-gray-900">{{ auth()->user()->business?->name ?? config('app.name') }}</span>
                <button type="button" @click="open = false" class="rounded-md px-2 py-1 text-sm text-gray-600 hover:bg-gray-100">{{ __('Close') }}</button>
            </div>
            <nav class="min-h-0 flex-1 space-y-1 overflow-y-auto px-4 py-5">
                @foreach ($links as $link)
                    @if (! $link['can'] || auth()->user()->can($link['can']))
                        <a href="{{ route($link['route']) }}" class="block rounded-md px-3 py-2 text-sm font-medium {{ request()->routeIs($link['active']) ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100 hover:text-gray-900' }}">
                            {{ $link['label'] }}
                        </a>
                    @endif
                @endforeach
            </nav>
            <div class="border-t border-gray-200 p-4">
                <form method="POST" action="{{ route('language.update') }}" class="mb-3">
                    @csrf
                    <input type="hidden" name="redirect_to" value="{{ url()->current() }}">
                    <label class="mb-1 block text-xs font-semibold uppercase text-gray-500">{{ __('Language') }}</label>
                    <select name="locale" onchange="this.form.submit()" class="w-full rounded-md border-gray-300 text-sm shadow-sm">
                        @foreach (\App\Support\LanguageCatalog::all() as $code => $language)
                            <option value="{{ $code }}" @selected(app()->getLocale() === $code)>{{ __($language) }}</option>
                        @endforeach
                    </select>
                </form>
                <div class="mb-3">
                    <div class="text-sm font-semibold text-gray-900">{{ auth()->user()->name }}</div>
                    <div class="truncate text-xs text-gray-500">{{ auth()->user()->email }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="w-full rounded-md border border-gray-300 px-3 py-2 text-left text-sm font-medium text-gray-700 hover:bg-gray-50">
                        {{ __('Log Out') }}
                    </button>
                </form>
            </div>
        </div>
    </aside>
</div>
