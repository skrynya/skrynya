<?php

namespace App\Services\CustomAttributes;

use App\Authorization\PermissionSet;
use App\Enums\Items\CustomAttributeType;
use App\Models\General\UnitOfMeasurement;
use App\Models\Items\CustomAttribute;
use App\Services\LocaleService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\LocalizationData\Models\Currency;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Skrynya\Laravel\Permissions\Facades\Permissions;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class AttributeFields
{
    private const ICON = 'regex:/^[a-z0-9][a-z0-9-]*(?::[a-z0-9][a-z0-9-]*)?$/D';

    public function __construct(private LocaleService $locales, private FormSchemaBuilder $builder, private AttributeOptions $options) {}

    /**
     * @param  array<array-key,mixed>  $choices
     * @return array<array-key,mixed>
     */
    public function schemas(PermissionSet $permissions, array $choices): array
    {
        $choices['type'] = array_map(fn ($type) => ['value' => $type->value, 'label' => __('custom_attribute.types.'.$type->value), 'disabled' => false], CustomAttributeType::cases());
        $choices['unit_of_measurement_id'] = UnitOfMeasurement::query()->orderBy('name')->get(['id', 'name', 'short_name', 'icon', 'translations'])
            ->map(fn ($unit) => ['value' => $unit->id, 'label' => $unit->translated_name.($unit->translated_short_name ? ' ('.$unit->translated_short_name.')' : ''), 'disabled' => false, 'icon' => $unit->icon ?: 'ruler'])->all();
        $choices['default_value'] = Country::query()->orderBy('name')->get(['code', 'name', 'translations'])
            ->map(fn ($country) => ['value' => $country->code, 'label' => $country->translated_name, 'disabled' => false])->all();
        $currencyOptions = Currency::query()->orderBy('name')->get(['code', 'name', 'sign', 'translations'])
            ->map(fn ($currency) => ['value' => $currency->code, 'label' => $currency->translated_name.' ('.$currency->code.($currency->sign ? ' · '.$currency->sign : '').')', 'disabled' => false])->all();
        $schemas = [];
        foreach (FormMode::cases() as $mode) {
            if (! $permissions->allows(Permissions::name('custom_attributes', $mode === FormMode::Create ? 'create' : 'edit', PermissionScope::Organization))) {
                $schemas[$mode->value] = null;

                continue;
            }
            $schema = $this->builder->build(CustomAttribute::class, $mode)->toArray();
            $schema['fields'] = array_values(array_filter($schema['fields'], fn ($field) => ! isset(AttributeScopes::RELATIONS[$field['key']]) || isset($choices[$field['key']])));
            foreach ($schema['fields'] as &$field) {
                if ($field['key'] === 'type') {
                    $field['props'] = ['optionAvatarFallback' => 'sliders-horizontal', 'optionAvatars' => array_map(fn ($type) => ['value' => $type->value, 'icon' => $type->icon()], CustomAttributeType::cases())];
                }
                if ($field['key'] === 'default_value') {
                    $field['props']['currencyOptions'] = $currencyOptions;
                }
                if (isset($choices[$field['key']])) {
                    $options = $choices[$field['key']];
                    $field['options'] = array_map(fn ($option) => Arr::only($option, ['value', 'label', 'disabled']), $options);
                    if (isset(AttributeScopes::RELATIONS[$field['key']]) || $field['key'] === 'unit_of_measurement_id') {
                        $field['props']['optionAvatars'] = array_map(fn ($option) => Arr::only($option, ['value', 'icon']), $options);
                    }
                }
            }
            unset($field);
            $schemas[$mode->value] = $schema;
        }

        return $schemas;
    }

    /** @return array<array-key,mixed> */
    public function translationFields(): array
    {
        $result = [];
        foreach ($this->locales->codes() as $locale) {
            foreach (['name' => 255, 'description' => 2000, 'default_value' => 255] as $key => $max) {
                $result[] = ['locale' => $locale, 'key' => $key, 'max' => $max, 'label' => __('custom_attribute.fields.'.$key)];
            }
        }

        return $result;
    }

    /** @return array<string,mixed> */
    public function translationValues(CustomAttribute $attribute): array
    {
        $result = [];
        foreach ($this->translationFields() as $field) {
            $value = $attribute->getTranslation($field['key'], $field['locale'], useFallback: false);
            $result[$field['locale']][$field['key']] = is_string($value) ? $value : null;
        }

        return $result;
    }

    /** @return array<string,mixed> */
    public function editValues(CustomAttribute $attribute): array
    {
        return [
            ...$attribute->only(array_diff($attribute->definitionFields(), ['type'])),
            'type' => $attribute->type->value,
            'min' => $attribute->min, 'max' => $attribute->max, 'step' => $attribute->step,
            'options' => $this->options->rows($attribute),
            ...AttributeScopes::ids($attribute),
        ];
    }

    /**
     * @param  array<string,mixed>  $input
     * @return array<string,mixed>
     */
    public function validate(Organization $org, CustomAttribute $attribute, array $input): array
    {
        if (! $attribute->exists && ! filled($input['code'] ?? null) && is_string($input['name'] ?? null)) {
            $input['code'] = substr(Str::slug($input['name'], '_'), 0, 100) ?: 'attribute_'.Str::lower((string) Str::ulid());
        }
        if (is_string($input['code'] ?? null)) {
            $input['code'] = Str::lower($input['code']);
        }
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_-]+$/D', Rule::unique(CustomAttribute::class, 'code')->where('organization_id', $org->id)->ignore($attribute->id)],
            'type' => ['required', Rule::enum(CustomAttributeType::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'icon' => ['required', 'string', 'max:128', self::ICON],
            'default_value' => ['nullable', 'string', 'max:255'],
            'unit_of_measurement_id' => ['nullable', new ShortflakeId, 'exists:unit_of_measurements,id'],
            'min' => ['nullable', 'numeric', 'between:-1000000000000,1000000000000'],
            'max' => ['nullable', 'numeric', 'between:-1000000000000,1000000000000'],
            'step' => ['nullable', 'numeric', 'gt:0', 'max:1000000000000'],
            'sort_order' => ['required', 'integer', 'between:0,1000000'],
            'options' => ['sometimes', 'array', 'list', 'max:200'],
            'options.*' => ['required', 'array:value,icon,color,foreground_color,translations'],
            'options.*.value' => ['required', 'string', 'max:255', 'distinct:strict'],
            'options.*.icon' => ['nullable', 'string', 'max:128', self::ICON],
            'options.*.color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'options.*.foreground_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'options.*.translations' => ['sometimes', 'array:'.implode(',', $this->locales->codes())],
            'translations' => ['sometimes', 'array:'.implode(',', $this->locales->codes())],
        ];
        foreach (['is_active', 'is_required', 'is_filterable', 'is_searchable'] as $flag) {
            $rules[$flag] = ['required', 'boolean'];
        }
        foreach (AttributeScopes::RELATIONS as $field => $relation) {
            $rules[$field] = ['sometimes', 'array', 'list', 'max:1000'];
            $rules[$field.'.*'] = [new ShortflakeId, 'distinct'];
        }
        foreach ($this->locales->codes() as $locale) {
            $rules['options.*.translations.'.$locale] = ['nullable', 'string', 'max:255'];
            $rules['translations.'.$locale] = ['sometimes', 'array:name,description,default_value'];
        }
        foreach ($this->translationFields() as $field) {
            $rules['translations.'.$field['locale'].'.'.$field['key']] = ['nullable', 'string', 'max:'.$field['max']];
        }
        $validator = Validator::make($input, $rules);
        $data = $validator->validate();
        $type = CustomAttributeType::from($data['type']);
        $choice = $type->hasOptions();
        $optionRows = $data['options'] ?? $this->options->rows($attribute);
        $values = array_column($optionRows, 'value');
        $errors = [];
        if ($choice && $values === []) {
            $errors['options'] = __('custom_attribute.options_required');
        }
        if ($type === CustomAttributeType::NUMBER && isset($data['min'], $data['max']) && (float) $data['min'] > (float) $data['max']) {
            $errors['max'] = __('custom_attribute.invalid_range');
        }
        $default = $data['default_value'] ?? null;
        if ($default !== null && $type === CustomAttributeType::COLOR) {
            $default = $data['default_value'] = Str::lower($default);
        } elseif ($default !== null && $type === CustomAttributeType::CURRENCY) {
            $default = $data['default_value'] = Str::upper($default);
        }
        if ($default !== null) {
            $valid = match ($type) {
                CustomAttributeType::SELECT, CustomAttributeType::MULTI_SELECT => in_array($default, $values, true),
                CustomAttributeType::NUMBER => is_numeric($default) && is_finite((float) $default)
                    && (! isset($data['min']) || (float) $default >= (float) $data['min'])
                    && (! isset($data['max']) || (float) $default <= (float) $data['max']),
                CustomAttributeType::COUNTRY => Country::query()->where('code', $default)->exists(),
                CustomAttributeType::CURRENCY => Currency::query()->where('code', $default)->exists(),
                CustomAttributeType::COLOR => preg_match('/^#[0-9a-f]{6}$/D', $default) === 1,
                CustomAttributeType::BOOLEAN => in_array($default, ['0', '1', 'true', 'false'], true),
                CustomAttributeType::DATE => ! Validator::make(['value' => $default], ['value' => ['date_format:Y-m-d']])->fails(),
                CustomAttributeType::DIMENSION => false,
                default => true,
            };
            if (! $valid) {
                $errors['default_value'] = __($type === CustomAttributeType::COLOR ? 'custom_attribute.invalid_option_color' : 'custom_attribute.invalid_default');
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $data;
    }

    /**
     * @param  array<string,mixed>  $input
     * @return array<array-key,mixed>
     */
    public function writeInput(CustomAttribute $attribute, array $input): array
    {
        $scalar = $attribute->definitionFields();
        $defaults = $attribute->exists
            ? [...$attribute->only($scalar), 'type' => $attribute->type->value, 'min' => $attribute->min, 'max' => $attribute->max, 'step' => $attribute->step]
            : $attribute->only(array_intersect($scalar, array_keys($attribute->getAttributes())));
        $input = Arr::only($input, [...$scalar, ...array_keys(AttributeScopes::RELATIONS), 'options', 'min', 'max', 'step', 'translations']);
        if ($attribute->exists && isset($input['type']) && $input['type'] !== $attribute->type->value && ! array_key_exists('default_value', $input)) {
            $defaults['default_value'] = null;
        }

        return [...$defaults, ...$input];
    }
}
