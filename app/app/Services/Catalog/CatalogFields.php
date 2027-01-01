<?php

namespace App\Services\Catalog;

use App\Authorization\PermissionSet;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\ItemType;
use App\Models\Items\Tag;
use App\Models\Storage\ContainerType;
use App\Models\Storage\EquipmentType;
use App\Services\Inventory\InventoryMedia;
use App\Services\LocaleService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Skrynya\Laravel\Permissions\Facades\Permissions;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class CatalogFields
{
    public function __construct(private LocaleService $locales, private FormSchemaBuilder $builder) {}

    /** @return list<array{locale: string, key: string, label: string, max: int}> */
    public function translationFields(CatalogKind $kind): array
    {
        return array_merge(...array_map(fn ($locale) => [
            ['locale' => $locale, 'key' => 'name', 'label' => __('catalog.fields.name'), 'max' => 255],
            ...($kind->isType() ? [['locale' => $locale, 'key' => 'description', 'label' => __('location.fields.description'), 'max' => 2000]] : []),
        ], $this->locales->codes()));
    }

    /** @return array<string, array<string, mixed>> */
    public function translationValues(Brand|Category|Tag|ItemType|ContainerType|EquipmentType $row): array
    {
        $translations = $row->getTranslations('name');

        return collect($this->locales->codes())->mapWithKeys(fn (string $locale) => [
            $locale => ['name' => $translations[$locale] ?? null, ...($row instanceof ItemType || $row instanceof ContainerType || $row instanceof EquipmentType ? ['description' => $row->getTranslations('description')[$locale] ?? null] : [])],
        ])->all();
    }

    /** @return list<string> */
    private function editableAttributes(Brand|Category|Tag|ItemType|ContainerType|EquipmentType $row): array
    {
        return [...array_values(array_diff($row->getFillable(), ['translations', 'extra'])), ...CatalogTypeFields::flags($row)];
    }

    /** @return array<string, mixed> */
    public function values(CatalogKind $kind, Brand|Category|Tag|ItemType|ContainerType|EquipmentType $row): array
    {
        $values = $row->only($this->editableAttributes($row));
        if ($row instanceof InventoryMediaOwner) {
            foreach ($row->inventoryMediaFields() as $field) {
                $values[$field] = $row->getAttribute($field) ? 'keep' : null;
            }
        }

        return [...$values, ...CatalogAssociations::ids($kind, $row)];
    }

    /** @return array<string, list<array{value: int, label: string, icon: string, disabled: bool}>> */
    public function choices(CatalogKind $kind, Organization $org, PermissionSet $permissions): array
    {
        $choices = [];
        foreach (CatalogAssociations::visible($kind, $permissions) as $field => [$model]) {
            $choices[$field] = array_values($model::query()->forOrganization($org)->orderBy('name')->orderBy('id')->get(['id', 'name', 'icon', 'translations'])
                ->map(fn ($row) => ['value' => $row->id, 'label' => $row->translated_name, 'icon' => $row->icon, 'disabled' => false])->all());
        }
        if ($kind === CatalogKind::Categories) {
            $choices['parent_id'] = CategoryHierarchy::options($org);
        }

        return $choices;
    }

    /**
     * @param  array<string, list<array{value: int, label: string, icon: string, disabled: bool}>>  $choices
     * @return array<string, mixed>
     */
    public function schemas(CatalogKind $kind, PermissionSet $permissions, array $choices): array
    {
        $choices = Arr::only($choices, [...array_keys(CatalogAssociations::visible($kind, $permissions, write: true)), 'parent_id']);
        $model = $kind->model();
        $allowed = array_values(array_unique([...$this->editableAttributes(new $model), ...array_keys($choices)]));
        $schemas = [];
        foreach (FormMode::cases() as $mode) {
            if (! $permissions->allows(Permissions::name($kind->domain(), $mode === FormMode::Create ? 'create' : 'edit', PermissionScope::Organization))) {
                $schemas[$mode->value] = null;

                continue;
            }
            $schema = $this->builder->build($model, $mode, allowedFields: $allowed)->toArray();
            foreach ($schema['fields'] as &$field) {
                if (! isset($choices[$field['key']])) {
                    continue;
                }
                $options = $choices[$field['key']];
                $field['options'] = array_map(fn ($option) => ['value' => $option['value'], 'label' => $option['label'], 'disabled' => $option['disabled'] ?? false], $options);
                $field['props']['optionAvatars'] = array_map(fn ($option) => Arr::only($option, ['value', 'icon']), $options);
            }
            unset($field);
            $schemas[$mode->value] = $schema;
        }

        return $schemas;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function validate(CatalogKind $kind, Organization $org, Brand|Category|Tag|ItemType|ContainerType|EquipmentType $row, array $input): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255', Rule::unique($row::class, 'name')->where('organization_id', $org->getKey())->ignore($row)],
            'icon' => ['required', 'string', 'max:128', 'regex:/^[a-z0-9][a-z0-9-]*(?::[a-z0-9][a-z0-9-]*)?$/D'],
            'translations' => ['sometimes', Rule::array($this->locales->codes())],
            'translations.*' => ['sometimes', Rule::array(['name'])],
            'translations.*.name' => ['nullable', 'string', 'max:255'],
        ];
        if ($kind->hasColor()) {
            $rules['color'] = ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'];
        }
        if ($row instanceof InventoryMediaOwner) {
            foreach (Arr::only(InventoryMedia::rules($row->exists), $row->inventoryMediaFields()) as $field => $mediaRules) {
                $rules[$field] = ['sometimes', ...$mediaRules];
            }
        }
        if ($row instanceof Category) {
            $rules['parent_id'] = ['sometimes', 'nullable', new ShortflakeId];
        }
        if ($kind->isType()) {
            $rules = CatalogTypeFields::rules($row, $org, $rules);
        }
        foreach (array_keys($kind->associations()) as $field) {
            $rules[$field] = ['sometimes', 'array', 'list', 'max:1000'];
            $rules[$field.'.*'] = [new ShortflakeId, 'distinct'];
        }
        $scalar = $row->only(array_intersect(['name', 'icon', 'color', 'code', 'description'], array_keys($row->getAttributes())));

        return Validator::make([...$scalar, ...Arr::only($input, array_keys($rules))], $rules)->validate();
    }
}
