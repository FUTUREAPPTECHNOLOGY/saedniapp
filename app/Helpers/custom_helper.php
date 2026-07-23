<?php

if (!function_exists('locale_direction')) {
    /**
     * Get the text direction for the given or current locale.
     */
    function locale_direction(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        return config("locales.directions.{$locale}", 'ltr');
    }
}

if (!function_exists('is_rtl')) {
    /**
     * Check if the current locale is RTL.
     */
    function is_rtl(?string $locale = null): bool
    {
        return locale_direction($locale) === 'rtl';
    }
}

if (!function_exists('locale_font')) {
    /**
     * Get the font for the given or current locale.
     */
    function locale_font(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        return config("locales.fonts.{$locale}", 'Inter');
    }
}

if (!function_exists('active_route')) {
    /**
     * Return a CSS class string if the current route matches.
     */
    function active_route(string $routeName, string $class = 'active'): string
    {
        return request()->routeIs($routeName) ? $class : '';
    }
}

if (!function_exists('format_number')) {
    /**
     * Format a number with locale-aware thousands separator.
     */
    function format_number(float|int $number, int $decimals = 0): string
    {
        return number_format($number, $decimals);
    }
}

if (!function_exists('format_currency')) {
    /**
     * Format a number as currency.
     */
    function format_currency(float|int $amount, string $currency = 'SAR', int $decimals = 2): string
    {
        return number_format($amount, $decimals) . ' ' . $currency;
    }
}

if (!function_exists('truncate')) {
    /**
     * Truncate a string to a given length.
     */
    function truncate(string $text, int $limit = 100, string $end = '...'): string
    {
        return \Illuminate\Support\Str::limit($text, $limit, $end);
    }
}

if (!function_exists('setting')) {
    /**
     * Get an application setting by key with an optional default.
     * Placeholder — wire up to a settings table or config as needed.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return config("settings.{$key}", $default);
    }
}
