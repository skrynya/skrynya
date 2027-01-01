<?php

namespace App\Services\Items;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Items\CustomAttributeType as Type;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Models\Items\ItemType;
use App\Models\Items\SerialNumber;
use App\Services\CustomAttributes\AttributeOptionDecorations;
use App\Services\Measurements\DimensionFields;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator as AttributeValidator;
use LogicException;
use Skrynya\Laravel\JsonExtra\Support\ExtraData;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\LocalizationData\Models\Currency;
use Skrynya\Laravel\Measurements\Dimension;
use Skrynya\Laravel\Measurements\Enums\DimensionUnit;
use Skrynya\Laravel\Organizations\Models\Organization;

final class ItemAttributeValues
{
    public const PREFIX = 'attribute__';

    private const MANUAL_KEY = '$manual_attribute_ids';

    /** @return list<int> */
    public static function manualIds(Item $item): array
    {
        $ids = $item->getExtraArray()[self::MANUAL_KEY] ?? [];

        return is_array($ids) ? array_values(array_filter($ids, 'is_int')) : [];
    }

    /** @return Collection<int, CustomAttribute> */
    public function definitions(Organization $org): Collection
    {
        return CustomAttribute::query()->forOrganization($org)->itemValues()->with(['categories:id', 'tags:id', 'applicableItemTypes:id'])
            ->orderBy('sort_order')->orderBy('id')->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function scope(CustomAttribute $attribute): array
    {
        return [
            'category_ids' => $attribute->categories->modelKeys(),
            'tag_ids' => $attribute->tags->modelKeys(),
            'item_type_id' => $attribute->applicableItemTypes->modelKeys(),
        ];
    }

    /**
     * @param  list<int>  $categories
     * @param  list<int>  $tags
     */
    public function applies(CustomAttribute $attribute, array $categories, array $tags, ?ItemType $type): bool
    {
        $scope = $this->scope($attribute);

        return (! array_filter($scope) && empty($attribute->item_types))
            || array_intersect($categories, $scope['category_ids']) !== []
            || array_intersect($tags, $scope['tag_ids']) !== []
            || ($type !== null && (in_array($type->id, $scope['item_type_id'], true) || in_array($type->code, $attribute->item_types ?? [], true)));
    }

    /**
     * @param  Collection<int, CustomAttribute>  $definitions
     * @param  array<string, mixed>  $choices
     * @return list<array<string,mixed>>
     */
    public function fields(Collection $definitions, array $choices, bool $manual = false): array
    {
        $fields = [];
        $countries = $currencies = null;
        $visibleIds = array_map(fn ($options) => array_column($options, 'value'), Arr::only($choices, ['category_ids', 'tag_ids', 'item_type_id']));
        $itemTypesByCode = array_column(array_filter($choices['item_type_id'] ?? [], fn ($option) => isset($option['code'])), 'value', 'code');
        foreach ($definitions as $attribute) {
            $scope = $this->scope($attribute);
            $legacyTypes = $attribute->item_types ?? [];
            $scope['item_type_id'] = array_unique([...$scope['item_type_id'], ...array_values(array_intersect_key($itemTypesByCode, array_fill_keys($legacyTypes, true)))]);
            $hasScope = (bool) array_filter($scope) || $legacyTypes !== [];
            // Never expose inaccessible taxonomy IDs in form metadata.
            $scope = array_intersect_key($scope, $visibleIds);
            foreach ($scope as $key => $ids) {
                $scope[$key] = array_values(array_intersect($ids, $visibleIds[$key]));
            }
            if (! $manual && $hasScope && ! array_filter($scope)) {
                continue;
            }
            $component = match ($attribute->type) {
                Type::NUMBER => 'number', Type::TEXTAREA => 'textarea', Type::SELECT, Type::BOOLEAN, Type::COUNTRY, Type::CURRENCY => 'select',
                Type::MULTI_SELECT => 'multi-select', Type::COLOR => 'color', Type::DIMENSION => 'dimension', default => 'input',
            };
            $options = match ($attribute->type) {
                Type::SELECT, Type::MULTI_SELECT => $this->choiceOptions($attribute),
                Type::BOOLEAN => [['value' => '1', 'label' => __('item.yes'), 'disabled' => false], ['value' => '0', 'label' => __('item.no'), 'disabled' => false]],
                Type::COUNTRY => $countries ??= array_map(fn ($option) => ['value' => $option['flag'], 'label' => $option['label'], 'disabled' => false], $choices['country_id'] ?? ItemReferences::countryOptions()),
                Type::CURRENCY => $currencies ??= $choices['attribute_currency'] ?? ItemReferences::currencyOptions(),
                Type::DIMENSION => array_map(fn ($unit) => ['value' => $unit, 'label' => $unit, 'disabled' => false], DimensionUnit::values()),
                default => [],
            };
            $props = array_filter([
                'min' => $attribute->min, 'max' => $attribute->max, 'step' => $attribute->step,
                'type' => $attribute->type === Type::DATE ? 'date' : null,
                'allowClear' => ! $attribute->is_required,
                'visibleWhenAny' => ! $manual && $hasScope ? array_filter($scope) : null,
                'attributeId' => $manual ? $attribute->id : null,
                'attributeIcon' => $manual ? $attribute->icon : null,
                ...($attribute->type === Type::DIMENSION ? DimensionFields::EDITOR_PROPS : []),
                ...($attribute->type->hasOptions() ? $this->optionAvatarProps($attribute) : []),
                ...($attribute->type === Type::COUNTRY ? ['optionAvatarFallback' => 'globe', 'searchable' => true, 'optionAvatars' => array_map(fn ($option) => ['value' => $option['value'], 'flag' => $option['value']], $options)] : []),
            ], fn ($value) => $value !== null);
            $fields[] = [
                'key' => self::PREFIX.$attribute->code, 'component' => $component, 'label' => $attribute->translated_name,
                'description' => $attribute->translated_description, 'group' => 'attributes', 'order' => 200 + $attribute->sort_order,
                'required' => ! $manual && $attribute->is_required, 'readOnly' => false, 'disabled' => false, 'translatable' => false,
                'placeholder' => null, 'options' => $options, 'props' => $props,
            ];
        }

        return $fields;
    }

    /**
     * @param  Collection<int, CustomAttribute>  $definitions
     * @return array<string, mixed>
     */
    public function values(Item|SerialNumber $item, Collection $definitions, bool $defaults = false): array
    {
        $extra = $item->getExtraArray();
        $values = [];
        foreach ($definitions as $definition) {
            $value = $extra[$definition->code] ?? ($defaults ? $definition->default_value : null);
            if ($definition->type === Type::BOOLEAN && $value !== null) {
                $value = in_array($value, [true, 1, '1', 'true'], true) ? '1' : '0';
            }
            if ($definition->type === Type::MULTI_SELECT && is_string($value)) {
                $value = [$value];
            }
            $values[self::PREFIX.$definition->code] = $value;
        }

        return $values;
    }

    /**
     * @param  Collection<int, CustomAttribute>  $definitions
     * @param  array<string,mixed>  $input
     * @param  list<int>  $categories
     * @param  list<int>  $tags
     */
    public function write(Item|SerialNumber $item, Collection $definitions, PermissionSet $permissions, array $input, array $categories, array $tags, ?ItemType $type): void
    {
        $submitted = $input['attributes'] ?? [];
        $serial = $item instanceof SerialNumber;
        $requested = $serial ? [] : array_values(array_map('intval', $input['manual_attribute_ids'] ?? []));
        if ($submitted !== [] || $requested !== []) {
            abort_unless($permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW), 403);
        }
        $eligible = $definitions->filter(fn ($attribute) => $attribute->organization_id === $item->organization_id
            && $attribute->isUsableItemAttribute() && (! $serial || $attribute->code !== 'image'));
        foreach ($requested as $id) {
            $definition = $eligible->find($id);
            if ($definition === null || ! array_key_exists($definition->code, $submitted)) {
                throw ValidationException::withMessages(['manual_attribute_ids' => __('item.invalid_attribute')]);
            }
        }
        $manual = $item instanceof Item ? array_values(array_unique([...self::manualIds($item), ...$requested])) : [];
        $allowed = $eligible->filter(fn ($attribute) => in_array($attribute->id, $manual, true)
            || $this->applies($attribute, $categories, $tags, $type))->keyBy('code');
        $existing = $item->getExtraArray();
        $rules = [];
        $data = [];
        $references = [];
        foreach ($submitted as $code => $value) {
            if (! $allowed->has($code)) {
                throw ValidationException::withMessages(['attributes.'.$code => __('item.invalid_attribute')]);
            }
        }
        foreach ($allowed as $code => $attribute) {
            $required = ! $serial && $attribute->is_required && $this->applies($attribute, $categories, $tags, $type);
            $required = $required || in_array($attribute->id, $requested, true);
            if (! array_key_exists($code, $submitted) && ($serial || ($item->exists && ! $required))) {
                continue;
            }
            // PATCH omissions retain the stored value; defaults apply only at creation.
            $value = array_key_exists($code, $submitted) ? $submitted[$code] : ($existing[$code] ?? (! $item->exists ? $attribute->default_value : null));
            if ($attribute->type === Type::MULTI_SELECT && is_string($value) && ! array_key_exists($code, $submitted)) {
                $value = [$value];
            }
            if ($attribute->type === Type::BOOLEAN && is_string($value) && in_array($value, ['true', 'false'], true)) {
                $value = $value === 'true';
            }
            $key = 'attributes.'.$code;
            $data[$code] = $value;
            $required = $required ? 'required' : 'nullable';
            $dimensionRules = $attribute->type === Type::DIMENSION ? DimensionFields::rules($key) : [];
            $rules[$key] = [$required, ...match ($attribute->type) {
                Type::TEXT, Type::TEXTAREA => ['string', 'max:2000'],
                Type::NUMBER => ['numeric', 'between:-1000000000000,1000000000000', ...($attribute->min !== null ? ['min:'.$attribute->min] : []), ...($attribute->max !== null ? ['max:'.$attribute->max] : [])],
                Type::SELECT => [Rule::in($attribute->options ?? [])],
                Type::MULTI_SELECT => ['array', 'list', 'max:200'],
                Type::BOOLEAN => ['boolean'],
                Type::DATE => ['date_format:Y-m-d'],
                Type::COUNTRY, Type::CURRENCY => ['string'],
                Type::COLOR => ['string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
                Type::DIMENSION => array_slice($dimensionRules[$key], 2),
            }];
            if ($attribute->type === Type::MULTI_SELECT) {
                $rules[$key.'.*'] = ['string', 'distinct', Rule::in($attribute->options ?? [])];
            }
            $rules += $dimensionRules;
            if (is_string($value) && trim($value) !== '' && in_array($attribute->type, [Type::COUNTRY, Type::CURRENCY], true)) {
                $references[$attribute->type->value][$key] = $value;
            }
        }
        Validator::make(['attributes' => $data], $rules)
            ->after(fn (AttributeValidator $validator) => $this->validateReferences($validator, $references))
            ->validate();
        if ($data === []) {
            return;
        }

        // Preserve unrelated metadata and refuse partial/invalid Extra just as
        // the package's individual setExtraKey calls do. Encode once after validation.
        $raw = $item->getAttributes();
        if ($item->exists && ! array_key_exists('extra', $raw)) {
            throw new LogicException('Load the extra column before merging metadata.');
        }
        $extra = ExtraData::decode($raw['extra'] ?? null);
        foreach ($data as $code => $value) {
            if ($value === null || $value === []) {
                Arr::forget($extra, (string) $code);
                $manual = array_values(array_diff($manual, [$allowed[$code]->id]));

                continue;
            }
            $attribute = $allowed[$code];
            $normalized = match ($attribute->type) {
                Type::BOOLEAN => (bool) $value, Type::NUMBER => (float) $value, Type::COLOR => strtolower($value),
                Type::DIMENSION => Dimension::fromValue($value)?->toStorageArray(), default => $value,
            };
            if ($normalized === null) {
                Arr::forget($extra, (string) $code);
                $manual = array_values(array_diff($manual, [$attribute->id]));
            } else {
                Arr::set($extra, (string) $code, $normalized);
            }
        }
        if (! $serial) {
            if ($manual === []) {
                unset($extra[self::MANUAL_KEY]);
            } else {
                $extra[self::MANUAL_KEY] = $manual;
            }
        }
        $item->replaceExtra($extra);
    }

    /** @return array<array-key,mixed> */
    private function optionAvatarProps(CustomAttribute $attribute): array
    {
        $decorations = AttributeOptionDecorations::for($attribute);
        if (! array_filter($decorations)) {
            return [];
        }

        return [
            'optionAvatarFallback' => $attribute->icon,
            'optionAvatars' => array_map(fn ($value) => [
                'value' => $value,
                'icon' => $decorations['option_icons'][$value] ?? null,
                'color' => $decorations['option_colors'][$value] ?? null,
                'foregroundColor' => $decorations['option_foreground_colors'][$value] ?? null,
            ], $attribute->options ?? []),
        ];
    }

    /** @return list<array{value:string,label:string,disabled:bool}> */
    private function choiceOptions(CustomAttribute $attribute): array
    {
        $labels = $attribute->translated_options;

        return array_map(fn ($value) => ['value' => $value, 'label' => $labels[$value] ?? $value, 'disabled' => false], $attribute->options ?? []);
    }

    /**
     * Validate reference data in one Eloquent query per dictionary, retaining
     * the normal per-attribute exists rule errors.
     *
     * @param  array<string, array<string, string>>  $references
     */
    private function validateReferences(AttributeValidator $validator, array $references): void
    {
        foreach ($references as $type => $fields) {
            $fields = array_filter($fields, fn ($field) => ! $validator->errors()->has($field), ARRAY_FILTER_USE_KEY);
            if ($fields === []) {
                continue;
            }
            $query = $type === Type::COUNTRY->value ? Country::query() : Currency::query();
            $codes = $query->whereIn('code', array_unique(array_values($fields)))->pluck('code')->all();
            foreach ($fields as $field => $value) {
                if (! in_array($value, $codes, true)) {
                    $validator->addFailure($field, 'Exists');
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function fromWeb(array $input): array
    {
        $values = [];
        foreach ($input as $key => $value) {
            if (str_starts_with($key, self::PREFIX)) {
                $values[substr($key, strlen(self::PREFIX))] = $value;
                unset($input[$key]);
            }
        }
        if ($values !== []) {
            $input['attributes'] = $values;
        }

        return $input;
    }
}
