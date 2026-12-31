<?php

namespace App\Services\CustomAttributes;

use App\Models\Items\CustomAttribute;
use App\Services\LocaleService;

final readonly class AttributeOptions
{
    public function __construct(private LocaleService $locales) {}

    /** @return array<array-key,mixed> */
    public function rows(CustomAttribute $attribute): array
    {
        $decorations = AttributeOptionDecorations::for($attribute);

        return array_map(function (string $value) use ($attribute, $decorations): array {
            $translations = [];
            foreach ($this->locales->codes() as $locale) {
                $labels = $attribute->getTranslation('options', $locale, useFallback: false);
                $translations[$locale] = is_array($labels) ? ($labels[$value] ?? null) : null;
            }

            return [
                'value' => $value,
                'icon' => $decorations['option_icons'][$value] ?? null,
                'color' => $decorations['option_colors'][$value] ?? null,
                'foreground_color' => $decorations['option_foreground_colors'][$value] ?? null,
                'translations' => (object) $translations,
            ];
        }, array_values(array_filter($attribute->options ?? [], 'is_string')));
    }

    /** @param array<array-key,mixed> $rows */
    public function replace(CustomAttribute $attribute, array $rows): void
    {
        $values = array_column($rows, 'value');
        $icons = $colors = $foregroundColors = [];
        $existingForeground = AttributeOptionDecorations::for($attribute)['option_foreground_colors'];
        foreach ($rows as $row) {
            if (! empty($row['icon'])) {
                $icons[$row['value']] = $row['icon'];
            }
            if (! empty($row['color'])) {
                $colors[$row['value']] = $row['color'];
            }
            // Older clients may omit the new field. Null explicitly restores automatic contrast.
            $foreground = array_key_exists('foreground_color', $row) ? $row['foreground_color'] : ($existingForeground[$row['value']] ?? null);
            if ($foreground !== null && $foreground !== '') {
                $foregroundColors[$row['value']] = $foreground;
            }
        }
        // Preserve other translated fields and unsubmitted locale labels; remove deleted options.
        $locales = array_unique([...$this->locales->codes(), ...array_keys($attribute->getTranslations('options'))]);
        foreach ($locales as $locale) {
            $old = $attribute->getTranslation('options', $locale, useFallback: false);
            $labels = array_intersect_key(is_array($old) ? $old : [], array_flip($values));
            foreach ($rows as $row) {
                if (array_key_exists($locale, $row['translations'] ?? [])) {
                    $label = $row['translations'][$locale];
                    if ($label === null || $label === '') {
                        unset($labels[$row['value']]);
                    } else {
                        $labels[$row['value']] = $label;
                    }
                }
            }
            $attribute->setTranslation('options', $locale, $labels ?: null);
        }
        // Once the editor writes canonical metadata, discard the historic fallback.
        $attribute->setTranslations(AttributeOptionDecorations::translationsWithoutDecorations($attribute->getTranslations()));
        $attribute->options = $values ?: null;
        $attribute->setExtraKey('option_icons', $icons ?: null);
        $attribute->setExtraKey('option_colors', $colors ?: null);
        $attribute->setExtraKey('option_foreground_colors', $foregroundColors ?: null);
    }
}
