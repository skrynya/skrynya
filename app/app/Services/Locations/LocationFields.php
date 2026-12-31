<?php

namespace App\Services\Locations;

use App\Enums\Location\LocationType;
use App\Models\Location\Location;
use App\Services\Inventory\InventoryMedia;
use App\Services\LocaleService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class LocationFields
{
    public const FIELDS = ['name', 'code', 'type', 'icon', 'location', 'description', 'is_active', 'image', 'image_header'];

    public function __construct(private LocaleService $locales, private FormSchemaBuilder $builder) {}

    /** @return array<string,mixed> */
    public function schema(FormMode $mode): array
    {
        return $this->builder->build(Location::class, $mode, allowedFields: self::FIELDS)->toArray();
    }

    /** @return array<array-key,mixed> */
    public function translationFields(): array
    {
        $result = [];
        foreach ($this->locales->codes() as $locale) {
            foreach (['name' => 255, 'description' => 2000] as $field => $max) {
                $result[] = ['locale' => $locale, 'key' => $field, 'max' => $max, 'label' => __('location.fields.'.$field)];
            }
        }

        return $result;
    }

    /** @return array<string,mixed> */
    public function values(Location $location): array
    {
        $values = [];
        foreach (self::FIELDS as $field) {
            $values[$field] = match ($field) {
                'type' => $location->type->value,
                'image', 'image_header' => $location->getAttribute($field) ? 'keep' : null,
                default => $location->getAttribute($field),
            };
        }

        return ['values' => $values, 'translations' => $this->translationValues($location)];
    }

    /** @return array<string,mixed> */
    public function translationValues(Location $location): array
    {
        $translations = [];
        foreach ($this->translationFields() as $field) {
            $value = $location->getTranslation($field['key'], $field['locale'], useFallback: false);
            $translations[$field['locale']][$field['key']] = is_string($value) ? $value : null;
        }

        return $translations;
    }

    /**
     * @param  array<string,mixed>  $input
     * @return array<string,mixed>
     */
    public function validate(Organization $organization, array $input, ?Location $location = null, bool $partial = false): array
    {
        $unique = fn (string $field) => Rule::unique(Location::class, $field)
            ->where('organization_id', $organization->id)->ignore($location?->id);
        $rules = [
            'values' => ['required', 'array:'.implode(',', self::FIELDS)],
            'values.name' => ['required', 'string', 'max:255', $unique('name')],
            'values.code' => ['required', 'string', 'max:50', $unique('code')],
            'values.type' => ['required', Rule::enum(LocationType::class)],
            'values.icon' => ['required', 'string', 'max:128', 'regex:/^[a-z0-9][a-z0-9-]*(?::[a-z0-9][a-z0-9-]*)?$/D'],
            'values.location' => ['nullable', 'string', 'max:255'],
            'values.description' => ['nullable', 'string', 'max:2000'],
            'values.is_active' => ['required', 'boolean'],
            'translations' => ['sometimes', 'array:'.implode(',', $this->locales->codes())],
        ];
        if ($partial && $location !== null) {
            $rules['values'][0] = 'present';
            foreach (['name', 'code', 'type', 'icon', 'is_active'] as $field) {
                array_unshift($rules['values.'.$field], 'sometimes');
            }
        }
        foreach (InventoryMedia::rules($location !== null) as $field => $mediaRules) {
            $rules['values.'.$field] = $mediaRules;
        }
        foreach ($this->locales->codes() as $locale) {
            $rules['translations.'.$locale] = ['sometimes', 'array:name,description'];
        }
        foreach ($this->translationFields() as $field) {
            $rules['translations.'.$field['locale'].'.'.$field['key']] = ['nullable', 'string', 'max:'.$field['max']];
        }

        return Validator::make($input, $rules)->validate();
    }
}
