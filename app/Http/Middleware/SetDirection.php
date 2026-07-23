<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetDirection
{
    /**
     * Share direction and locale variables with all Blade views.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = app()->getLocale();
        $direction = config("locales.directions.{$locale}", 'ltr');

        view()->share('direction', $direction);
        view()->share('currentLocale', $locale);
        view()->share('isRtl', $direction === 'rtl');
        view()->share('currentFont', config("locales.fonts.{$locale}", 'Inter'));

        return $next($request);
    }
}
