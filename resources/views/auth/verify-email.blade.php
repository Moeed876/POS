<x-guest-layout>
    @php
        $businessMailEnabled = (bool) data_get(auth()->user()?->business?->invoice_settings, 'mail.smtp_enabled', false);
    @endphp

    <div class="mb-4 text-sm text-gray-600">
        {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
    </div>

    @if ($businessMailEnabled || (app()->environment('local') && config('mail.default') === 'smtp'))
        <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ __('Email delivery is configured for SMTP. Use Resend Verification Email if the first message did not arrive.') }}
        </div>
    @elseif (app()->environment('local') && config('mail.default') === 'log')
        <div class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ __('Email delivery is currently set to the local log driver. To send verification email to an inbox, set MAIL_MAILER=smtp and add valid SMTP username and password in .env. For now, verification links are written to storage/logs/laravel.log.') }}
        </div>
    @endif

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-green-600">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    {{ __('Resend Verification Email') }}
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
