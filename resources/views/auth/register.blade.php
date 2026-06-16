<x-guest-layout>
    <div class="mb-6">
        <p class="text-sm font-semibold uppercase text-blue-700">{{ __('Create company account') }}</p>
        <h2 class="mt-2 text-2xl font-bold text-gray-950">{{ __('Register') }}</h2>
        <p class="mt-2 text-sm text-gray-600">{{ __('Set up your business profile and owner login in one step.') }}</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-6">
        @csrf

        <section>
            <h3 class="text-sm font-bold uppercase text-gray-500">{{ __('Owner') }}</h3>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="name" :value="__('Name')" />
                    <x-text-input id="name" class="mt-1 block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="email" :value="__('Email')" />
                    <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>
            </div>
        </section>

        <section class="border-t border-gray-200 pt-5">
            <h3 class="text-sm font-bold uppercase text-gray-500">{{ __('Business') }}</h3>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="business_name" :value="__('Business Name')" />
                    <x-text-input id="business_name" class="mt-1 block w-full" type="text" name="business_name" :value="old('business_name')" required autocomplete="organization" />
                    <x-input-error :messages="$errors->get('business_name')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="business_phone" :value="__('Business Phone')" />
                    <x-text-input id="business_phone" class="mt-1 block w-full" type="text" name="business_phone" :value="old('business_phone')" autocomplete="tel" />
                    <x-input-error :messages="$errors->get('business_phone')" class="mt-2" />
                </div>
                <div class="sm:col-span-2">
                    <x-input-label for="business_address" :value="__('Business Address')" />
                    <textarea id="business_address" name="business_address" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('business_address') }}</textarea>
                    <x-input-error :messages="$errors->get('business_address')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="currency" :value="__('Currency')" />
                    <x-text-input id="currency" class="mt-1 block w-full" type="text" name="currency" list="currency-options" :value="old('currency', 'USD')" required maxlength="8" autocomplete="off" :placeholder="__('Search currency code or name')" />
                    <datalist id="currency-options">
                        @foreach ($currencies as $code => $name)
                            <option value="{{ $code }}">{{ $code }} - {{ $name }}</option>
                        @endforeach
                    </datalist>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Type to search, then select a currency code.') }}</p>
                    <x-input-error :messages="$errors->get('currency')" class="mt-2" />
                </div>
                <input type="hidden" name="timezone" value="{{ config('app.timezone') }}">
            </div>
        </section>

        <section class="border-t border-gray-200 pt-5">
            <h3 class="text-sm font-bold uppercase text-gray-500">{{ __('Security') }}</h3>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="password" :value="__('Password')" />
                    <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="new-password" />
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
                    <x-text-input id="password_confirmation" class="mt-1 block w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
                    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                </div>
            </div>
        </section>

        <section class="border-t border-gray-200 pt-5">
            <h3 class="text-sm font-bold uppercase text-gray-500">{{ __('Email delivery') }}</h3>
            <p class="mt-1 text-sm text-gray-600">{{ __('Optional: enter a real Gmail account and Gmail app password to send verification emails from this company account.') }}</p>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="gmail_address" :value="__('Sender Gmail')" />
                    <x-text-input id="gmail_address" class="mt-1 block w-full" type="email" name="gmail_address" :value="old('gmail_address')" autocomplete="off" placeholder="yourcompany@gmail.com" />
                    <x-input-error :messages="$errors->get('gmail_address')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="gmail_app_password" :value="__('Gmail app password')" />
                    <x-text-input id="gmail_app_password" class="mt-1 block w-full" type="password" name="gmail_app_password" autocomplete="off" :placeholder="__('Use a Gmail app password')" />
                    <p class="mt-1 text-xs text-gray-500">{{ __('Do not enter your normal Gmail password.') }}</p>
                    <x-input-error :messages="$errors->get('gmail_app_password')" class="mt-2" />
                </div>
            </div>
        </section>

        <div class="flex flex-col gap-3 border-t border-gray-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
            <a class="text-sm font-semibold text-blue-700 hover:text-blue-900" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <button class="rounded-md bg-gray-900 px-6 py-3 text-sm font-bold text-white shadow-sm hover:bg-gray-800">
                {{ __('Register') }}
            </button>
        </div>
    </form>
</x-guest-layout>
