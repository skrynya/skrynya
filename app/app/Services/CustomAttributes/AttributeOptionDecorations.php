<?php

namespace App\Services\CustomAttributes;

use App\Models\Items\CustomAttribute;
use Skrynya\Laravel\Translations\TranslationDictionary;

/** Older Warehouse Manager records stored non-translatable decorations in translations. */
final class AttributeOptionDecorations
{
    public const FIELDS = ['option_icons', 'option_colors', 'option_foreground_colors'];

    /** @return array<string, array<string, string>> */
    public static function for(CustomAttribute $attribute): array
    {
        return self::read($attribute->options ?? [], $attribute->getExtraArray(), $attribute->getTranslations());
    }

    /**
     * @param  array<array-key,mixed>  $extra
     * @param  array<array-key,mixed>  $options
     * @param  array<string,mixed>  $translations
     * @return array<string, array<string, string>>
     */
    public static function read(array $options, array $extra, array $translations): array
    {
        $allowed = array_fill_keys(array_filter($options, 'is_string'), true);
        $result = [];
        foreach (self::FIELDS as $field) {
            $legacy = is_array($translations[$field] ?? null) ? $translations[$field] : [];
            $current = is_array($extra[$field] ?? null) ? $extra[$field] : [];
            $values = array_intersect_key(array_replace($legacy, $current), $allowed);
            $result[$field] = [];
            foreach ($values as $option => $value) {
                if (! is_string($value) || trim($value) === '') {
                    continue;
                }
                if ($field === 'option_icons' && strlen($value) <= 100) {
                    $result[$field][$option] = $value;
                } elseif ($field !== 'option_icons' && preg_match('/\A#[0-9a-f]{3}(?:[0-9a-f]{3})?\z/iD', $value)) {
                    $result[$field][$option] = strlen($value) === 4 ? '#'.$value[1].$value[1].$value[2].$value[2].$value[3].$value[3] : $value;
                }
            }
        }

        return $result;
    }

    /**
     * @param  array<string,mixed>  $translations
     * @return array<array-key,mixed>
     */
    public static function translationsWithoutDecorations(array $translations): array
    {
        return TranslationDictionary::normalize(array_diff_key($translations, array_fill_keys(self::FIELDS, true)));
    }
}
