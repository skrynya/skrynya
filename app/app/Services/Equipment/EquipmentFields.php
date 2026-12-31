<?php

namespace App\Services\Equipment;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Storage\StorageUnitOrderType;
use App\Models\Relations\InventoryMorphs;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentType;
use App\Services\Containers\ContainerParentOptions;
use App\Services\Containers\ContainerParents;
use App\Services\Inventory\InventoryMedia;
use App\Services\LocaleService;
use App\Services\Measurements\DimensionFields;
use App\Services\Spatial\SpatialDimensions;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class EquipmentFields
{
    public function __construct(private FormSchemaBuilder $builder, private LocaleService $locales) {}

    /** @return array<array-key,mixed> */
    public function schemas(Organization $org, PermissionSet $permissions): array
    {
        $parents = ContainerParentOptions::read($org, $permissions, types: InventoryMorphs::EQUIPMENT_PARENTS);
        $types = $permissions->allows(PermissionNames::EQUIPMENT_TYPES_VIEW) ? EquipmentType::query()->forOrganization($org)->orderBy('name')->get()->map(fn ($type) => ['value' => $type->id, 'label' => $type->translated_name, 'icon' => $type->icon, 'color' => $type->color, 'disabled' => ! $type->is_active])->all() : [];
        $choices = ['parent' => $parents, 'equipment_type_id' => $types, 'order_type' => array_map(fn ($value) => ['value' => $value, 'label' => __('equipment.'.$value), 'disabled' => false], StorageUnitOrderType::values())];
        $schemas = [];
        foreach (FormMode::cases() as $mode) {
            $can = $permissions->allows($mode === FormMode::Create ? PermissionNames::EQUIPMENTS_CREATE : PermissionNames::EQUIPMENTS_EDIT);
            if (! $can) {
                $schemas[$mode->value] = null;

                continue;
            }
            $schema = $this->builder->build(Equipment::class, $mode)->toArray();
            $schema['fields'] = array_values(array_filter($schema['fields'], fn ($field) => $field['key'] !== 'equipment_type_id' || $permissions->allows(PermissionNames::EQUIPMENT_TYPES_VIEW)));
            foreach ($schema['fields'] as &$field) {
                if (isset($choices[$field['key']])) {
                    $field['options'] = array_map(fn ($option) => Arr::only($option, ['value', 'label', 'disabled']), $choices[$field['key']]);
                    $field['props']['optionAvatars'] = array_map(fn ($option) => Arr::only($option, ['value', 'icon', 'color']), $choices[$field['key']]);
                }
            }
            unset($field);
            $schemas[$mode->value] = $schema;
        }

        return $schemas;
    }

    /** @return array<string,mixed> */
    public function values(Equipment $row, PermissionSet $permissions): array
    {
        $values = $row->only(['friendly_name', 'code', 'order_type', 'icon']);
        $values['order_type'] = $row->order_type->value;
        if ($permissions->allows(PermissionNames::EQUIPMENT_TYPES_VIEW)) {
            $values['equipment_type_id'] = $row->equipment_type_id;
        }
        $values['parent'] = $row->parent_type && ContainerParents::canViewType($row->parent_type, $permissions) ? $row->parent_type.':'.$row->parent_id : null;
        $values['dimension'] = DimensionFields::values($row->dimension);
        $values['thickness_mm'] = SpatialDimensions::thickness($row->thickness);
        foreach (InventoryMedia::FIELDS as $field) {
            $values[$field] = $row->getAttribute($field) ? 'keep' : null;
        }

        return $values;
    }

    /** @return array<array-key,mixed> */
    public function translations(): array
    {
        return array_map(fn ($locale) => ['locale' => $locale, 'key' => 'friendly_name', 'max' => 255, 'label' => __('equipment.name')], $this->locales->codes());
    }

    /** @return array<string,mixed> */
    public function translationValues(Equipment $row): array
    {
        return collect($this->locales->codes())->mapWithKeys(fn ($locale) => [$locale => ['friendly_name' => $row->getTranslation('friendly_name', $locale, useFallback: false)]])->all();
    }

    /** @return array<string,mixed> */
    public function rules(Equipment $row, Organization $org): array
    {
        return [
            'friendly_name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:255', Rule::unique('equipments', 'code')->where('organization_id', $org->id)->ignore($row->id)],
            'equipment_type_id' => [$row->exists ? 'sometimes' : 'required', new ShortflakeId],
            'parent' => [$row->exists ? 'sometimes' : 'required', 'nullable', 'regex:/^(location|floor|room):[0-9]+$/D'],
            'order_type' => ['required', Rule::enum(StorageUnitOrderType::class)],
            'icon' => ['nullable', 'string', 'max:255', 'regex:/^[a-zA-Z0-9:_-]+$/D'],
            'thickness_mm' => ['nullable', 'numeric', 'between:0.1,1000', 'decimal:0,4'],
            ...DimensionFields::rules(), ...InventoryMedia::rules($row->exists),
            'translations' => ['sometimes', 'array'],
            'translations.*' => ['array:friendly_name'],
            'translations.*.friendly_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
