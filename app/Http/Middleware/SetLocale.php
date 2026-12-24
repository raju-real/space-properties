<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Applies the language (English / Bengali) chosen with the language switcher */
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('locale', $request->cookie('locale', config('app.locale')));
        if (in_array($locale, ['en', 'bn'], true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
