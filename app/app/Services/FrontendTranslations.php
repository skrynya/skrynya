<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;

final class FrontendTranslations
{
    /** @return array<string, string> */
    public function forLocale(string $locale): array
    {
        $translations = [];
        foreach (config('locales.frontend_groups', []) as $group) {
            $fallback = Lang::get($group, [], config('app.fallback_locale'), false);
            $localized = Lang::get($group, [], $locale, false);
            $lines = array_replace_recursive(
                is_array($fallback) ? $fallback : [],
                is_array($localized) ? $localized : [],
            );
            foreach (Arr::dot($lines) as $key => $value) {
                if (is_string($value)) {
                    $translations[$group.'.'.$key] = $value;
                }
            }
        }

        return $translations;
    }
}
