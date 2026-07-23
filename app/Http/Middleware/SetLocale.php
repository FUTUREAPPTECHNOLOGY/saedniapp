<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Set the application locale based on priority:
     * 1) query param  2) session  3) Accept-Language header  4) default
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('locales.supported', ['ar', 'en']);

        $locale = $request->query('lang')
            ?? session('locale')
            ?? $this->getPreferredLocale($request, $supported)
            ?? config('app.locale');

        if (!in_array($locale, $supported)) {
            $locale = config('app.locale');
        }

        app()->setLocale($locale);
        session(['locale' => $locale]);

        return $next($request);
    }

    private function getPreferredLocale(Request $request, array $supported): ?string
    {
        $preferred = $request->getPreferredLanguage($supported);
        return $preferred ?: null;
    }
}
