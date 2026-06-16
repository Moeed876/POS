<x-guest-layout>
    <div class="mb-6">
        <p class="text-sm font-semibold uppercase text-blue-700">{{ __('Welcome back') }}</p>
        <h2 class="mt-2 text-2xl font-bold text-gray-950">{{ __('Login to your POS') }}</h2>
        <p class="mt-2 text-sm text-gray-600">{{ __('Use your business account to continue managing sales and stock.') }}</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" autocomplete="off" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="off" data-lpignore="true" data-1p-ignore="true" placeholder="owner@example.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="off" data-lpignore="true" data-1p-ignore="true" :placeholder="__('Enter password')" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between gap-3">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm font-semibold text-blue-700 hover:text-blue-900" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>

        <button class="w-full rounded-md bg-gray-900 px-4 py-3 text-sm font-bold text-white shadow-sm hover:bg-gray-800">
            {{ __('Log in') }}
        </button>

        <p class="text-center text-sm text-gray-600">
            {{ __('New company?') }}
            <a href="{{ route('register') }}" class="font-semibold text-blue-700 hover:text-blue-900">{{ __('Register') }}</a>
        </p>
    </form>
</x-guest-layout>
