<?php

namespace App\Services;

class LocaleService
{
    /**
     * Get all supported locales.
     */
    public function getSupportedLocales(): array
    {
        return config('locales.supported', ['ar', 'en']);
    }

    /**
     * Get the current application locale.
     */
    public function getCurrentLocale(): string
    {
        return app()->getLocale();
    }

    /**
     * Get the text direction for the current locale.
     */
    public function getDirection(): string
    {
        $locale = $this->getCurrentLocale();
        return config("locales.directions.{$locale}", 'ltr');
    }

    /**
     * Check if the current locale is RTL.
     */
    public function isRtl(): bool
    {
        return $this->getDirection() === 'rtl';
    }

    /**
     * Get the font for the current locale.
     */
    public function getFont(): string
    {
        $locale = $this->getCurrentLocale();
        return config("locales.fonts.{$locale}", 'Inter');
    }

    /**
     * Switch the application locale.
     */
    public function switchLocale(string $locale): void
    {
        if (in_array($locale, $this->getSupportedLocales())) {
            app()->setLocale($locale);
            session(['locale' => $locale]);
        }
    }
}
