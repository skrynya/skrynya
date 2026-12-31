<?php

namespace App\Services\SystemSettings;

use App\Enums\SystemSettings\SystemSettingsSection;
use App\Models\General\Icon;
use App\Models\General\UnitOfMeasurement;
use App\Models\General\UnitOfMeasurementType;
use App\Services\LocaleService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\LocalizationData\Models\Currency;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class ReferenceFields
{
    public function __construct(private LocaleService $locales, private FormSchemaBuilder $formSchema) {}

    /** @return array<string, array{type: string, required: bool, max: int}> */
    private function writeDefinitions(SystemSettingsSection $section): array
    {
        $text = fn (int $max = 255, bool $required = false): array => ['type' => 'text', 'required' => $required, 'max' => $max];
        $icon = ['type' => 'icon', 'required' => false, 'max' => 128];
        $active = ['type' => 'boolean', 'required' => true, 'max' => 0];

        return match ($section) {
            SystemSettingsSection::Countries => [
                'name' => $text(required: true), 'code' => $text(2, true), 'iso3' => $text(3), 'numeric_code' => $text(3),
                'capital' => $text(), 'phone_code' => $text(), 'is_active' => $active,
            ],
            SystemSettingsSection::Currencies => [
                'name' => $text(required: true), 'code' => $text(3, true), 'sign' => $text(), 'icon' => $icon,
            ],
            SystemSettingsSection::UnitTypes => [
                'name' => $text(required: true), 'code' => $text(required: true), 'description' => $text(2000),
                'icon' => [...$icon, 'required' => true], 'color' => $text(7, true), 'is_active' => $active,
            ],
            SystemSettingsSection::Units => [
                'name' => $text(required: true), 'short_name' => $text(50), 'icon' => [...$icon, 'max' => 100], 'allows_fractional_quantity' => $active,
            ],
            SystemSettingsSection::Icons => ['name' => [...$icon, 'required' => true]],
            SystemSettingsSection::Appearance => [],
        };
    }

    /** @return array<string, int> */
    private function translations(SystemSettingsSection $section): array
    {
        return match ($section) {
            SystemSettingsSection::Countries => ['name' => 255, 'friendly_name' => 255, 'capital' => 255],
            SystemSettingsSection::Currencies => ['name' => 255, 'friendly_name' => 255],
            SystemSettingsSection::UnitTypes => ['name' => 255, 'friendly_name' => 255, 'description' => 2000],
            SystemSettingsSection::Units => ['name' => 255, 'friendly_name' => 255, 'short_name' => 50],
            default => [],
        };
    }

    /** @return array<string, mixed> */
    public function schema(SystemSettingsSection $section, bool $canSelectUnitType, FormMode $mode = FormMode::Edit): array
    {
        $allowedFields = array_keys($this->writeDefinitions($section));
        if ($section === SystemSettingsSection::Units && $canSelectUnitType) {
            $allowedFields[] = 'unit_of_measurement_type_id';
        }
        $schema = $this->formSchema->build($section->model(), $mode, allowedFields: $allowedFields);

        $translations = [];
        foreach ($this->locales->available() as $locale) {
            foreach ($this->translations($section) as $key => $max) {
                $translations[] = [
                    'locale' => $locale['code'], 'key' => $key, 'max' => $max,
                    'label' => __('system_settings.fields.'.$key),
                ];
            }
        }

        return [...$schema->toArray(), 'translations' => $translations];
    }

    /** @return array<string, mixed> */
    public function values(SystemSettingsSection $section, Model $row, bool $canSelectUnitType): array
    {
        $values = [];
        foreach ($this->writeDefinitions($section) as $key => $definition) {
            $values[$key] = $row instanceof UnitOfMeasurement && $key === 'allows_fractional_quantity' ? $row->allowsFractionalQuantity() : $row->getAttribute($key);
        }
        if ($row instanceof UnitOfMeasurement && $canSelectUnitType) {
            $values['unit_of_measurement_type_id'] = $row->unit_of_measurement_type_id === null ? null : (string) $row->unit_of_measurement_type_id;
        }

        return ['values' => $values, 'translations' => $this->translationValues($section, $row)];
    }

    /** @return array<string,mixed> */
    public function translationValues(SystemSettingsSection $section, Model $row): array
    {
        $translations = [];
        if ($row instanceof Country || $row instanceof Currency || $row instanceof UnitOfMeasurementType || $row instanceof UnitOfMeasurement) {
            foreach ($this->locales->codes() as $locale) {
                foreach ($this->translations($section) as $key => $max) {
                    $value = $row->getTranslation($key, $locale, useFallback: false);
                    $translations[$locale][$key] = is_string($value) ? $value : null;
                }
            }
        }

        return $translations;
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function validate(SystemSettingsSection $section, Model $row, array $input, bool $canSelectUnitType): array
    {
        $definitions = $this->writeDefinitions($section);
        $canSelect = $section === SystemSettingsSection::Units && $canSelectUnitType;
        $keys = [...array_keys($definitions), ...($canSelect ? ['unit_of_measurement_type_id'] : [])];
        $rules = ['values' => [$row->exists ? 'present' : 'required', 'array:'.implode(',', $keys)]];
        foreach ($definitions as $key => $definition) {
            $rules['values.'.$key] = $definition['type'] === 'boolean'
                ? ['sometimes', 'boolean']
                : [...($row->exists || ! $definition['required'] ? ['sometimes'] : []), $definition['required'] ? 'required' : 'nullable', 'string', 'max:'.$definition['max']];
            if ($definition['type'] === 'icon') {
                $rules['values.'.$key][] = 'regex:/^[a-z0-9][a-z0-9-]*(?::[a-z0-9][a-z0-9-]*)?$/D';
            }
            if ($key === 'color') {
                $rules['values.'.$key][] = 'regex:/^#[0-9a-fA-F]{6}$/D';
            }
            if (in_array($key, ['code', 'iso3', 'numeric_code'], true) || ($key === 'name' && ($row instanceof Icon || $row instanceof UnitOfMeasurementType || $row instanceof UnitOfMeasurement))) {
                $unique = Rule::unique($row->getTable(), $key);
                $rules['values.'.$key][] = $row->exists ? $unique->ignore($row->getKey()) : $unique;
            }
            if ($key === 'iso3' || ($key === 'code' && $row instanceof Currency)) {
                $rules['values.'.$key][] = 'regex:/^[A-Z]{3}$/D';
            }
            if ($key === 'code' && $row instanceof Country) {
                $rules['values.'.$key][] = 'regex:/^[A-Z]{2}$/D';
            }
            if ($key === 'numeric_code') {
                $rules['values.'.$key][] = 'regex:/^[0-9]{3}$/D';
            }
            if ($key === 'code' && $row instanceof UnitOfMeasurementType) {
                $rules['values.'.$key][] = 'regex:/^[a-z0-9][a-z0-9_-]*$/D';
            }
        }
        if ($canSelect) {
            $rules['values.unit_of_measurement_type_id'] = ['sometimes', 'nullable', new ShortflakeId, Rule::exists('unit_of_measurement_types', 'id')];
        }

        $fields = $this->translations($section);
        if ($fields !== []) {
            $codes = $this->locales->codes();
            $rules['translations'] = ['sometimes', 'array:'.implode(',', $codes)];
            foreach ($codes as $locale) {
                $rules['translations.'.$locale] = ['sometimes', 'array:'.implode(',', array_keys($fields))];
                foreach ($fields as $key => $max) {
                    $rules['translations.'.$locale.'.'.$key] = ['sometimes', 'nullable', 'string', 'max:'.$max];
                }
            }
        } else {
            $rules['translations'] = ['prohibited'];
        }

        return Validator::make($input, $rules)->validate();
    }
}
