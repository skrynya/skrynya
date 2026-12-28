<?php

namespace App\Services\Items;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Items\Item;
use App\Services\Inventory\InventoryMedia;
use App\Services\LocaleService;
use App\Services\Measurements\DimensionFields;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;
use Skrynya\Laravel\Gtin\Rules\GtinRule;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Skrynya\Laravel\Permissions\Facades\Permissions;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class ItemFields
{
    public function __construct(private LocaleService $locales, private FormSchemaBuilder $builder) {}

    /**
     * @return list<array<string,mixed>>
     */
    public function translationFields(): array
    {
        $fields = [];
        foreach ($this->locales->codes() as $locale) {
            foreach (['name' => 255, 'description' => 2000] as $key => $max) {
                $fields[] = ['locale' => $locale, 'key' => $key, 'max' => $max, 'label' => __('item.'.$key)];
            }
        }

        return $fields;
    }

    /**
     * @return array<string, mixed>
     */
    public function translationValues(Item $item): array
    {
        $values = [];
        foreach (['name', 'description'] as $key) {
            $translations = $item->getTranslations($key);
            foreach ($this->locales->codes() as $locale) {
                $values[$locale][$key] = $translations[$locale] ?? null;
            }
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $choices
     * @param  list<array<string,mixed>>  $attributes
     * @return array<string, mixed>
     */
    public function schemas(PermissionSet $permissions, array $choices, array $attributes = []): array
    {
        $result = [];
        foreach (FormMode::cases() as $mode) {
            $operation = $mode === FormMode::Create ? 'create' : 'edit';
            if (! $permissions->allows(Permissions::name('items', $operation, PermissionScope::Organization))) {
                $result[$mode->value] = null;

                continue;
            }
            $schema = $this->builder->build(Item::class, $mode)->toArray();
            $schema['fields'] = array_values(array_filter($schema['fields'], fn ($field) => (! isset(ItemReferences::FIELDS[$field['key']]) || isset($choices[$field['key']]))
                && (! ($field['props']['hideWhenEmpty'] ?? false) || ! empty($choices[$field['key']]))
                && ($field['key'] !== 'serial_number' || $mode === FormMode::Create && $permissions->allows(PermissionNames::SERIAL_NUMBERS_CREATE))
                && ($field['key'] !== 'bundle_mode' || $mode === FormMode::Create)));
            foreach ($schema['fields'] as &$field) {
                $bundleTypes = array_column(array_filter($choices['item_type_id'] ?? [], fn ($option) => $option['supportsBundle'] ?? false), 'value');
                if ($field['key'] === 'variant_group_id') {
                    $field['props']['hiddenWhenAny'] = ['item_type_id' => $bundleTypes];
                }
                if ($field['key'] === 'bundle_mode') {
                    $field['props']['visibleWhenAny'] = ['item_type_id' => $bundleTypes];
                    $field['props']['optionAvatarFallback'] = 'boxes';
                    $field['options'] = [['value' => 'virtual', 'label' => __('item.bundle_virtual'), 'disabled' => false], ['value' => 'physical', 'label' => __('item.bundle_physical'), 'disabled' => false]];
                    $field['props']['optionAvatars'] = [['value' => 'virtual', 'icon' => 'layers'], ['value' => 'physical', 'icon' => 'package']];
                    $field['placeholder'] = __('item.bundle_virtual');
                }
                if ($field['key'] === 'total_quantity') {
                    $types = $choices['item_type_id'] ?? [];
                    $units = $choices['unit_of_measurement_id'] ?? [];
                    $field['props']['hiddenWhenAny'] = ['item_type_id' => $bundleTypes];
                    $field['props']['stepOverrides'] = [
                        ['when' => ['item_type_id' => array_column(array_filter($types, fn ($option) => $option['requiresSerial']), 'value')], 'step' => 1],
                        ['when' => ['unit_of_measurement_id' => array_column(array_filter($units, fn ($option) => ! $option['allowsFractionalQuantity']), 'value')], 'step' => 1],
                        ['when' => ['unit_of_measurement_id' => [null, ''], 'item_type_id' => array_column(array_filter($types, fn ($option) => ! $option['allowsFractionalQuantity']), 'value')], 'step' => 1],
                    ];
                }
                if ($field['key'] === 'serial_number') {
                    $field['props']['visibleWhen'] = ['field' => 'item_type_id', 'values' => array_column(array_filter($choices['item_type_id'] ?? [], fn ($option) => $option['requiresSerial'] ?? false), 'value')];
                }
                if ($field['key'] === 'brand_id') {
                    if (isset($choices['brandAvailability'])) {
                        $field['props']['optionAvailability'] = [
                            'field' => 'category_ids',
                            'byValue' => $choices['brandAvailability'],
                            'emptyPlaceholder' => __('item.brand_select_category_first'),
                            'unavailablePlaceholder' => __('item.brand_no_matching_categories'),
                            'invalidDescription' => __('item.brand_existing_category_conflict'),
                        ];
                    } else {
                        $field['readOnly'] = true;
                        $field['description'] = __('item.brand_category_permission');
                    }
                }
                if (isset($choices[$field['key']])) {
                    $options = $choices[$field['key']];
                    if ($mode === FormMode::Create && ($field['props']['hideDisabledOptions'] ?? false)) {
                        $options = array_values(array_filter($options, fn ($option) => ! $option['disabled']));
                    }
                    $field['options'] = array_map(fn ($option) => Arr::only($option, ['value', 'label', 'disabled']), $options);
                    $field['props']['optionAvatars'] = array_map(fn ($option) => Arr::only($option, ['value', 'icon', 'flag']), $options);
                }
            }
            unset($field);
            $schema['fields'] = [...$schema['fields'], ...$attributes];
            $result[$mode->value] = $schema;
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function values(Item $item, PermissionSet $permissions): array
    {
        $values = $item->only(array_diff($item->getFillable(), ['extra', 'translations', 'images', ...InventoryMedia::FIELDS, ...array_keys(ItemReferences::FIELDS)]));
        foreach (ItemReferences::visible($permissions) as $field => [, , , $many]) {
            if (! $many) {
                $values[$field] = $item->getAttribute($field);
            } elseif (! $item->exists) {
                $values[$field] = [];
            }
        }
        foreach ($item->inventoryMediaFields() as $field) {
            $values[$field] = $item->getAttribute($field) ? 'keep' : null;
        }

        return [...$values, ...($permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW) ? ['variant_group_id' => $item->variant_group_id] : []), ...ItemReferences::ids($item), 'ean' => $item->ean?->__toString(), 'dimension' => DimensionFields::values($item->dimension), 'expires_at' => $item->expires_at, 'batch_number' => $item->batch_number];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function validate(Item $item, array $input): array
    {
        $rules = [
            'name' => [$item->exists ? 'sometimes' : 'required', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'icon' => ['sometimes', 'required', 'string', 'max:128', 'regex:/^[a-z0-9][a-z0-9-]*(?::[a-z0-9][a-z0-9-]*)?$/D'],
            'ean' => ['sometimes', 'nullable', new GtinRule],
            'total_quantity' => ['sometimes', 'required', 'numeric', 'between:0,99999999.9999', 'decimal:0,4'],
            'bundle_mode' => ['sometimes', 'nullable', Rule::in(['virtual', 'physical'])],
            'variant_group_id' => ['sometimes', 'nullable', new ShortflakeId],
            'serial_number' => ['sometimes', 'nullable', 'string', 'max:255'],
            'expires_at' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'batch_number' => ['sometimes', 'nullable', 'string', 'max:255'],
            'translations' => ['sometimes', Rule::array($this->locales->codes())],
            'translations.*' => ['sometimes', Rule::array(['name', 'description'])],
            'translations.*.name' => ['nullable', 'string', 'max:255'],
            'translations.*.description' => ['nullable', 'string', 'max:2000'],
            'attributes' => ['sometimes', 'array'],
            'manual_attribute_ids' => ['sometimes', 'array', 'list', 'max:1000'],
            'manual_attribute_ids.*' => [new ShortflakeId, 'distinct'],
            ...DimensionFields::rules(),
            ...InventoryMedia::rules($item->exists),
        ];
        foreach (ItemReferences::FIELDS as $field => [, , , $many]) {
            $rules[$field] = $many ? ['sometimes', 'array', 'list', 'max:1000'] : ['sometimes', 'nullable', new ShortflakeId];
            if ($many) {
                $rules[$field.'.*'] = [new ShortflakeId, 'distinct'];
            }
        }

        return Validator::make($input, $rules)->validate();
    }
}
