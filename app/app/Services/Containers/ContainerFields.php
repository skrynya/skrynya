<?php

namespace App\Services\Containers;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Storage\Container;
use App\Models\Storage\ContainerType;
use App\Services\Inventory\InventoryMedia;
use App\Services\LocaleService;
use App\Services\Measurements\DimensionFields;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Skrynya\Laravel\Permissions\Facades\Permissions;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class ContainerFields
{
    public function __construct(private LocaleService $locales, private FormSchemaBuilder $builder) {}

    /** @return array<string, mixed> */
    public function schemas(Organization $org, PermissionSet $permissions): array
    {
        $choices = ['parent' => ContainerParents::options($org, $permissions)];
        if ($permissions->allows(PermissionNames::CONTAINER_TYPES_VIEW)) {
            $choices['container_type_id'] = ContainerType::query()->forOrganization($org)->orderByTranslation('name')->get()->map(fn (ContainerType $type) => [
                'value' => $type->id, 'label' => $type->translated_name, 'icon' => $type->icon, 'color' => $type->color, 'disabled' => ! $type->is_active,
            ])->all();
        }
        $schemas = [];
        foreach (FormMode::cases() as $mode) {
            if (! $permissions->allows(Permissions::name('containers', $mode === FormMode::Create ? 'create' : 'edit', PermissionScope::Organization))) {
                $schemas[$mode->value] = null;

                continue;
            }
            $schema = $this->builder->build(Container::class, $mode)->toArray();
            $schema['fields'] = array_values(array_filter($schema['fields'], fn ($f) => $f['key'] !== 'container_type_id' || isset($choices['container_type_id'])));
            foreach ($schema['fields'] as &$field) {
                if (isset($choices[$field['key']])) {
                    $options = $choices[$field['key']];
                    $field['options'] = array_map(fn ($option) => Arr::only($option, ['value', 'label', 'disabled']), $options);
                    $field['props']['optionAvatars'] = array_map(fn ($option) => Arr::only($option, ['value', 'icon', 'color']), $options);
                }
            }
            unset($field);
            $schemas[$mode->value] = $schema;
        }

        return $schemas;
    }

    /** @return array<string, mixed> */
    public function values(Container $container, PermissionSet $permissions): array
    {
        $values = $container->only(['friendly_name', 'code', 'order_number', 'is_active']);
        if ($permissions->allows(PermissionNames::CONTAINER_TYPES_VIEW)) {
            $values['container_type_id'] = $container->container_type_id;
        }
        $values['parent'] = ContainerParents::visibleCurrent($container, $permissions);
        $values['dimension'] = DimensionFields::values($container->dimension);
        foreach (InventoryMedia::FIELDS as $field) {
            $values[$field] = $container->getAttribute($field) ? 'keep' : null;
        }

        return $values;
    }

    /** @return list<array<string, mixed>> */
    public function translationFields(): array
    {
        return array_map(fn ($locale) => ['locale' => $locale, 'key' => 'friendly_name', 'max' => 255, 'label' => __('container.name')], $this->locales->codes());
    }

    /** @return array<string, mixed> */
    public function translationValues(Container $container): array
    {
        $result = [];
        foreach ($this->locales->codes() as $locale) {
            $result[$locale]['friendly_name'] = $container->getTranslation('friendly_name', $locale, useFallback: false);
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function validate(Container $container, Organization $org, array $input): array
    {
        if ($container->exists) {
            $input = ['friendly_name' => $container->friendly_name, ...$input];
        }

        return Validator::make($input, [
            ...$this->rules($container, $org),
            'contents' => ['sometimes', 'array', 'max:'.ContainerContents::LIMIT],
        ])->validate();
    }

    /** @return array<string, mixed> */
    public function rules(Container $container, Organization $org): array
    {
        $rules = [
            'friendly_name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:255', Rule::unique('containers', 'code')->where('organization_id', $org->id)->ignore($container->id),
                function ($attribute, $value, $fail) use ($org, $container): void {
                    if (! is_string($value) || ($container->exists && $value === $container->code)) {
                        return;
                    }
                    if (! ContainerLink::validSegment($value)) {
                        $fail(__('container.invalid_code'));

                        return;
                    }
                    if (Container::query()->forOrganization($org)->when($container->exists, fn ($query) => $query->whereKeyNot($container->id))
                        ->whereRaw('lower(code) = ?', [strtolower($value)])->exists()) {
                        $fail(__('validation.unique', ['attribute' => __('container.code')]));
                    }
                },
            ],
            'container_type_id' => ['nullable', new ShortflakeId],
            'parent' => ['nullable', 'string', 'regex:/\\A(location|floor|room|equipment|shelf|vehicle|container):[1-9][0-9]{0,15}\\z/D'],
            'order_number' => ['sometimes', 'required', 'integer', 'between:0,1000000'],
            'is_active' => ['sometimes', 'required', 'boolean'],
            ...DimensionFields::rules(),
            ...InventoryMedia::rules($container->exists),
            'translations' => ['sometimes', 'array:'.implode(',', $this->locales->codes())],
        ];
        foreach ($this->locales->codes() as $locale) {
            $rules['translations.'.$locale] = ['sometimes', 'array:friendly_name'];
            $rules['translations.'.$locale.'.friendly_name'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }
}
