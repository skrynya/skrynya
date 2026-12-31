<?php

namespace App\Services\Vehicles;

use App\Models\Storage\Vehicle;
use App\Services\Inventory\InventoryMedia;
use App\Services\LocaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class VehicleFields
{
    private const BASE = ['name', 'vin_number', 'icon', 'registration_plate', 'odometer_km', ...InventoryMedia::FIELDS];

    public function __construct(private FormSchemaBuilder $schema, private LocaleService $locales, private InventoryMedia $media) {}

    /**
     * @return array<string,mixed>
     */
    public static function input(Request $request): array
    {
        return $request->only([...self::BASE, ...array_keys(VehicleRelations::KEYS), 'translations']);
    }

    /**
     * @param  array<string,bool>  $caps
     * @param  array<string,array<int,array{value:int,label:string,icon:string,image:?string}>>  $choices
     * @return array<string,mixed>
     */
    public function schemas(array $caps, array $choices): array
    {
        $schemas = [];
        foreach (FormMode::cases() as $mode) {
            $key = $mode === FormMode::Create ? 'canCreate' : 'canEdit';
            $schemas[$mode->value] = null;
            if (! $caps[$key]) {
                continue;
            }
            $schema = $this->schema->build(Vehicle::class, $mode, allowedFields: [...self::BASE, ...array_keys($choices)])->toArray();
            foreach ($schema['fields'] as &$field) {
                if (isset($choices[$field['key']])) {
                    $field['options'] = array_map(fn ($opt) => [...Arr::only($opt, ['value', 'label']), 'disabled' => false], $choices[$field['key']]);
                    $field['props']['optionAvatars'] = array_map(fn ($opt) => Arr::only($opt, ['value', 'icon', 'image']), $choices[$field['key']]);
                }
            }
            unset($field);
            $schemas[$mode->value] = $schema;
        }

        return $schemas;
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function translationFields(): array
    {
        return array_map(fn ($locale) => ['locale' => $locale, 'key' => 'name', 'max' => 255, 'label' => __('vehicle.name')], $this->locales->codes());
    }

    /**
     * @return array<string,mixed>
     */
    public function translations(Vehicle $row): array
    {
        return collect($this->locales->codes())->mapWithKeys(fn ($code) => [$code => ['name' => $row->getTranslation('name', $code, useFallback: false)]])->all();
    }

    /**
     * @param  array<string,bool>  $caps
     * @return array<string,mixed>
     */
    public function edit(Vehicle $row, array $caps): array
    {
        $values = $row->only(['name', 'icon', 'vin_number']);
        foreach (VehicleRelations::KEYS as $key => [, $cap]) {
            if ($caps[$cap]) {
                $values[$key] = $row->getAttribute($key);
            }
        }
        foreach (InventoryMedia::FIELDS as $field) {
            $values[$field] = $this->media->url($row, $field) !== null ? 'keep' : null;
        }

        return [...$values, 'registration_plate' => $row->directory_service['registration_plate'] ?? null, 'odometer_km' => $row->directory_service['odometer_km'] ?? null];
    }

    /**
     * @return array<string,list<mixed>>
     */
    public function rules(Vehicle $row, Organization $org): array
    {
        $rules = [
            'name' => [...($row->exists ? ['sometimes'] : []), 'required', 'string', 'max:255'],
            'vin_number' => ['nullable', 'string', 'max:255', Rule::unique(Vehicle::class, 'vin_number')->where('organization_id', $org->id)->ignore($row->id)],
            'icon' => ['sometimes', 'required', 'string', 'max:128', 'regex:/^[a-z0-9][a-z0-9-]*(?::[a-z0-9][a-z0-9-]*)?$/D'],
            'registration_plate' => ['nullable', 'string', 'max:64'],
            'odometer_km' => ['nullable', 'integer', 'between:0,999999999'],
            'translations' => ['sometimes', 'array:'.implode(',', $this->locales->codes())],
            'translations.*' => ['array:name'], 'translations.*.name' => ['nullable', 'string', 'max:255'],
            ...InventoryMedia::rules($row->exists),
        ];
        foreach (VehicleRelations::KEYS as $key => [,, $model]) {
            $rules[$key] = ['nullable', new ShortflakeId, Rule::exists($model, 'id')->where('organization_id', $org->id)];
        }

        return $rules;
    }
}
