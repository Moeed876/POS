<?php

namespace App\Http\Middleware;

use App\Support\LanguageCatalog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale', $request->cookie('locale', config('app.locale', 'en')));

        if (! in_array($locale, LanguageCatalog::codes(), true)) {
            $locale = 'en';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
