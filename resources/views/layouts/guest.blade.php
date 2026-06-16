<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ in_array(app()->getLocale(), ['ar', 'ur'], true) ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Universal POS') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen bg-[#eef6ff]">
            <form method="POST" action="{{ route('language.update') }}" class="fixed right-4 top-4 z-20">
                @csrf
                <input type="hidden" name="redirect_to" value="{{ url()->full() }}">
                <select name="locale" onchange="this.form.submit()" class="rounded-md border-gray-300 bg-white text-sm shadow-sm">
                    @foreach (\App\Support\LanguageCatalog::all() as $code => $language)
                        <option value="{{ $code }}" @selected(app()->getLocale() === $code)>{{ __($language) }}</option>
                    @endforeach
                </select>
            </form>

            <div class="mx-auto grid min-h-screen max-w-7xl items-center gap-8 px-6 py-10 lg:grid-cols-[430px_1fr] lg:px-8">
                <section class="hidden lg:block">
                    <a href="{{ url('/') }}" class="flex items-center gap-3">
                        <x-application-logo class="h-11 w-auto text-gray-900" />
                        <span class="text-xl font-bold text-gray-950">{{ __('Universal POS') }}</span>
                    </a>
                    <h1 class="mt-10 text-4xl font-bold leading-tight text-gray-950">{{ __('A focused workspace for daily retail operations.') }}</h1>
                    <p class="mt-4 text-base leading-7 text-gray-600">{{ __('Sign in to manage sales, inventory, purchases, receipts, customers, suppliers, and reports from one secure business account.') }}</p>
                    <div class="mt-8 grid gap-3">
                        <div class="rounded-lg border bg-white p-4 shadow-sm">
                            <p class="font-semibold text-gray-950">{{ __('Tenant-safe data') }}</p>
                            <p class="mt-1 text-sm text-gray-600">{{ __('Each company works in its own business space.') }}</p>
                        </div>
                        <div class="rounded-lg border bg-white p-4 shadow-sm">
                            <p class="font-semibold text-gray-950">{{ __('Receipt-ready workflow') }}</p>
                            <p class="mt-1 text-sm text-gray-600">{{ __('Sales and purchases stay searchable and printable.') }}</p>
                        </div>
                    </div>
                </section>

                <section class="mx-auto w-full max-w-2xl">
                    <div class="mb-6 flex items-center justify-center lg:hidden">
                        <a href="{{ url('/') }}" class="flex items-center gap-3">
                            <x-application-logo class="h-10 w-auto text-gray-900" />
                            <span class="text-lg font-bold text-gray-950">{{ __('Universal POS') }}</span>
                        </a>
                    </div>
                    <div class="rounded-lg border bg-white p-6 shadow-sm sm:p-8">
                        {{ $slot }}
                    </div>
                </section>
            </div>
        </div>
    </body>
</html>
