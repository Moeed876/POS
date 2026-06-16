<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ in_array(app()->getLocale(), ['ar', 'ur'], true) ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'Universal POS') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <main class="min-h-screen bg-[#eef6ff]">
            <section class="mx-auto flex min-h-screen max-w-7xl flex-col px-6 py-6 lg:px-8">
                <header class="flex items-center justify-between">
                    <a href="{{ url('/') }}" class="flex items-center gap-3">
                        <x-application-logo class="h-10 w-auto text-gray-900" />
                        <span class="text-lg font-bold text-gray-950">{{ __('Universal POS') }}</span>
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-800 shadow-sm">{{ __('Dashboard') }}</a>
                    @else
                        <form method="POST" action="{{ route('language.update') }}">
                            @csrf
                            <input type="hidden" name="redirect_to" value="{{ url()->full() }}">
                            <select name="locale" onchange="this.form.submit()" class="rounded-md border-gray-300 bg-white text-sm shadow-sm">
                                @foreach (\App\Support\LanguageCatalog::all() as $code => $language)
                                    <option value="{{ $code }}" @selected(app()->getLocale() === $code)>{{ __($language) }}</option>
                                @endforeach
                            </select>
                        </form>
                    @endauth
                </header>

                <div class="grid flex-1 items-center gap-12 py-12 lg:grid-cols-[1fr_520px]">
                    <div>
                        <p class="text-sm font-semibold uppercase text-blue-700">{{ __('Retail, pharmacy, grocery, warehouse') }}</p>
                        <h1 class="mt-4 max-w-3xl text-4xl font-bold leading-tight text-gray-950 sm:text-5xl">
                            {{ __('Run sales, purchases, stock, and receipts from one clean POS workspace.') }}
                        </h1>
                        <p class="mt-5 max-w-2xl text-lg leading-8 text-gray-600">
                            {{ __('Universal POS gives your business a fast checkout, inventory control, customer and supplier records, and receipt history with business data kept separate for every company.') }}
                        </p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            <a href="{{ route('login') }}" class="rounded-md bg-gray-900 px-6 py-3 text-sm font-bold text-white shadow-sm">{{ __('Login') }}</a>
                            <a href="{{ route('register') }}" class="rounded-md border border-gray-300 bg-white px-6 py-3 text-sm font-bold text-gray-900 shadow-sm">{{ __('Create company') }}</a>
                        </div>
                        <div class="mt-10 grid max-w-2xl gap-4 sm:grid-cols-3">
                            <div class="rounded-lg border bg-white p-4 shadow-sm">
                                <div class="text-2xl font-bold text-gray-950">{{ __('Fast') }}</div>
                                <p class="mt-1 text-sm text-gray-600">{{ __('Barcode-ready checkout with held sales.') }}</p>
                            </div>
                            <div class="rounded-lg border bg-white p-4 shadow-sm">
                                <div class="text-2xl font-bold text-gray-950">{{ __('Exact') }}</div>
                                <p class="mt-1 text-sm text-gray-600">{{ __('Stock updates from sales and purchases.') }}</p>
                            </div>
                            <div class="rounded-lg border bg-white p-4 shadow-sm">
                                <div class="text-2xl font-bold text-gray-950">{{ __('Clear') }}</div>
                                <p class="mt-1 text-sm text-gray-600">{{ __('Sale and purchase receipt search.') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg border bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between border-b pb-4">
                            <div>
                                <p class="text-sm font-semibold text-gray-500">{{ __('Today') }}</p>
                                <h2 class="text-xl font-bold text-gray-950">{{ __('Checkout overview') }}</h2>
                            </div>
                            <span class="rounded-md bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">{{ __('Live POS') }}</span>
                        </div>
                        <div class="mt-5 grid gap-3 sm:grid-cols-2">
                            <div class="rounded-lg bg-gray-50 p-4">
                                <p class="text-sm text-gray-500">{{ __('Sales') }}</p>
                                <p class="mt-2 text-3xl font-bold text-gray-950">24</p>
                            </div>
                            <div class="rounded-lg bg-gray-50 p-4">
                                <p class="text-sm text-gray-500">{{ __('Low Stock') }}</p>
                                <p class="mt-2 text-3xl font-bold text-gray-950">6</p>
                            </div>
                        </div>
                        <div class="mt-5 space-y-3">
                            @foreach ([
                                ['Pain Relief Tablet', 'MED-PAIN-001', '2.25'],
                                ['Rice 5kg Bag', 'GRC-RICE-5KG', '11.50'],
                                ['USB Cable', 'USB-CBL-001', '5.00'],
                            ] as [$name, $sku, $price])
                                <div class="flex items-center justify-between rounded-lg border bg-white p-3">
                                    <div>
                                        <p class="font-semibold text-gray-950">{{ $name }}</p>
                                        <p class="text-xs text-gray-500">{{ $sku }}</p>
                                    </div>
                                    <span class="font-bold text-gray-950">{{ $price }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </body>
</html>
