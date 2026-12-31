<?php

namespace App\Services\Backups\Legacy;

use App\Services\CustomAttributes\AttributeOptionDecorations;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Translations\TranslationDictionary;

/** Only reference entities have natural identities. Never match physical stock by its name. */
final class LegacyCatalogDeduplication
{
    public const SCOPES = [
        'category_custom_attribute' => 'category_id',
        'tag_custom_attribute' => 'tag_id',
        'item_type_custom_attribute' => 'item_type_id',
    ];

    private const ITEM_TYPE_DEFAULTS = [
        'is_physical' => true, 'allows_fractional_quantity' => false, 'requires_serial_number' => false,
        'requires_expiration_date' => false, 'requires_parent' => false, 'can_contain_items' => false,
        'supports_bundle_components' => false, 'can_attach_to_storage_locations' => true, 'is_active' => true,
    ];

    /** @var array<string,array<int|string,array<string,mixed>|null>> */
    private array $planned = [];

    public static function key(string $table): ?string
    {
        return match ($table) {
            'brands', 'categories', 'tags' => 'name',
            'item_types', 'equipment_types', 'container_types', 'custom_attributes' => 'code',
            default => null,
        };
    }

    /**
     * @param  array<string,mixed>  $incoming
     * @return array<array-key,mixed>|null
     */
    public function candidate(string $table, int $organizationId, array $incoming): ?array
    {
        $key = self::key($table);
        if ($key === null || ! is_string($incoming[$key] ?? null) || $incoming[$key] === '') {
            return null;
        }
        $value = $incoming[$key];
        if (! array_key_exists($value, $this->planned[$table] ?? [])) {
            $rows = DB::table($table)->where('organization_id', $organizationId)->where($key, $value)->limit(2)->get();
            $this->planned[$table][$value] = $rows->count() === 1 ? (array) $rows->first() : null;
        }
        $candidate = $this->planned[$table][$value];

        return $candidate !== null && self::compatible($table, $candidate, $incoming) ? $candidate : null;
    }

    /** @param array<string,mixed> $row */
    public function remember(string $table, array $row): void
    {
        $key = self::key($table);
        if ($key !== null && is_string($row[$key] ?? null)) {
            $this->planned[$table][$row[$key]] = $row;
        }
    }

    /**
     * @param  array<string,mixed>  $current
     * @param  array<string,mixed>  $incoming
     */
    public static function compatible(string $table, array $current, array $incoming): bool
    {
        if ($table === 'categories') {
            return ($current['parent_id'] ?? null) === ($incoming['parent_id'] ?? null);
        }
        if ($table === 'item_types') {
            $a = LegacyRows::object($current['extra'] ?? null);
            $b = LegacyRows::object($incoming['extra'] ?? null);
            foreach (self::ITEM_TYPE_DEFAULTS as $field => $default) {
                if ((bool) ($a[$field] ?? $default) !== (bool) ($b[$field] ?? $default)) {
                    return false;
                }
            }
        }
        if ($table !== 'custom_attributes') {
            return true;
        }

        if (($current['type'] ?? null) !== ($incoming['type'] ?? null)
            || (bool) ($current['is_required'] ?? false) !== (bool) ($incoming['is_required'] ?? false)
            || (bool) ($current['is_active'] ?? true) !== (bool) ($incoming['is_active'] ?? true)) {
            return false;
        }
        $a = $current['unit_of_measurement_id'] ?? null;
        $b = $incoming['unit_of_measurement_id'] ?? null;
        if ($a !== null && $b !== null && $a !== $b) {
            return false;
        }
        $a = LegacyRows::object($current['extra'] ?? null);
        $b = LegacyRows::object($incoming['extra'] ?? null);
        foreach (['min', 'max', 'step'] as $field) {
            if (($a[$field] ?? null) != ($b[$field] ?? null) || (($a[$field] ?? null) === null) !== (($b[$field] ?? null) === null)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Merge only compatible reference metadata, preserving existing values on conflicts.
     *
     * @param  array<string,mixed>  $current
     * @param  array<string,mixed>  $incoming
     * @return array<string,mixed>
     */
    public static function merge(string $table, array $current, array $incoming, bool $global = false): array
    {
        $result = $current;
        foreach (['description', 'icon', 'color', 'image', 'image_header'] as $field) {
            if (($result[$field] ?? null) === null && isset($incoming[$field])) {
                $result[$field] = $incoming[$field];
            }
        }
        $existingTranslations = LegacyRows::object($current['translations'] ?? null);
        $importedTranslations = LegacyRows::object($incoming['translations'] ?? null);
        $result['translations'] = array_replace_recursive($importedTranslations, $existingTranslations);
        $extra = LegacyRows::object($current['extra'] ?? null);
        $importedExtra = LegacyRows::object($incoming['extra'] ?? null);
        if ($table === 'custom_attributes') {
            $oldOptions = LegacyRows::object($current['options'] ?? null);
            $newOptions = LegacyRows::object($incoming['options'] ?? null);
            $options = array_values(array_unique([...$oldOptions, ...$newOptions], SORT_STRING));
            $result['options'] = $options ?: null;
            $result['unit_of_measurement_id'] = $current['unit_of_measurement_id'] ?? $incoming['unit_of_measurement_id'] ?? null;
            $codes = array_values(array_unique([...LegacyRows::object($current['item_types'] ?? null), ...LegacyRows::object($incoming['item_types'] ?? null)]));
            $result['item_types'] = $global ? null : ($codes ?: null);
            $old = AttributeOptionDecorations::read($oldOptions, $extra, $existingTranslations);
            $new = AttributeOptionDecorations::read($newOptions, $importedExtra, $importedTranslations);
            foreach (AttributeOptionDecorations::FIELDS as $field) {
                $extra[$field] = array_replace($new[$field], $old[$field]) ?: null;
            }
            // Resolve both translation layouts before merging option labels.
            $result['translations'] = AttributeOptionDecorations::translationsWithoutDecorations($result['translations']);
            $oldLabels = TranslationDictionary::localesFor($existingTranslations, 'options');
            $newLabels = TranslationDictionary::localesFor($importedTranslations, 'options');
            foreach (array_unique([...array_keys($oldLabels), ...array_keys($newLabels)]) as $locale) {
                $labels = array_replace(is_array($newLabels[$locale] ?? null) ? $newLabels[$locale] : [], is_array($oldLabels[$locale] ?? null) ? $oldLabels[$locale] : []);
                $result['translations'] = TranslationDictionary::with($result['translations'], 'options', $locale, $labels);
            }
        }
        // Preserve existing policy fields. Retain unresolved photo references when present.
        if (isset($importedExtra['legacy_media_references'])) {
            $extra['legacy_media_references'] = array_replace($importedExtra['legacy_media_references'], $extra['legacy_media_references'] ?? []);
        }
        $result['extra'] = $extra;

        return $result;
    }
}
