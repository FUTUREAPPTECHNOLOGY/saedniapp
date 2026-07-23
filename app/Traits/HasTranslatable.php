<?php

namespace App\Traits;

trait HasTranslatable
{
    /**
     * Get a translation for a field in a given locale.
     */
    public function translate(string $field, ?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        $value = $this->getRawOriginal($field) ?? $this->getAttribute($field);

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded[$locale] ?? $decoded[config('app.fallback_locale', 'en')] ?? null;
            }
            return $value;
        }

        if (is_array($value)) {
            return $value[$locale] ?? $value[config('app.fallback_locale', 'en')] ?? null;
        }

        return null;
    }

    /**
     * Set a translation for a field.
     */
    public function setTranslation(string $field, string $locale, string $value): static
    {
        $current = $this->getAttribute($field);
        if (!is_array($current)) {
            $current = json_decode($current ?? '{}', true) ?? [];
        }
        $current[$locale] = $value;
        $this->setAttribute($field, $current);
        return $this;
    }

    /**
     * Get all translations for a field.
     */
    public function getTranslations(string $field): array
    {
        $value = $this->getAttribute($field);
        if (is_string($value)) {
            return json_decode($value, true) ?? [];
        }
        return is_array($value) ? $value : [];
    }

    /**
     * Build a translatable array from request fields.
     * e.g., name_ar, name_en → ['ar' => ..., 'en' => ...]
     */
    public static function buildTranslatableArray(array $data, string $field, array $locales = ['ar', 'en']): array
    {
        $result = [];
        foreach ($locales as $locale) {
            $key = $field . '_' . $locale;
            if (array_key_exists($key, $data)) {
                $result[$locale] = $data[$key];
            }
        }
        return $result;
    }
}
