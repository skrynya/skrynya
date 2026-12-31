<?php

namespace App\Services\Collections;

use App\Models\Items\ItemCollection;
use App\Services\Inventory\InventoryMedia;
use App\Services\LocaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class CollectionFields
{
    public const FIELDS = ['name', 'code', 'description', 'icon', 'color', 'is_active', ...InventoryMedia::FIELDS];

    public function __construct(private LocaleService $locales, private FormSchemaBuilder $builder, private InventoryMedia $media) {}

    /**
     * @return array<string,mixed>
     */
    public static function input(Request $request): array
    {
        return $request->only([...self::FIELDS, 'translations']);
    }

    /**
     * @param  array<string,bool>  $caps
     * @return array<string,mixed>
     */
    public function schemas(array $caps): array
    {
        return ['create' => $caps['canCreate'] ? $this->builder->build(ItemCollection::class, FormMode::Create, allowedFields: self::FIELDS)->toArray() : null,
            'edit' => $caps['canEdit'] ? $this->builder->build(ItemCollection::class, FormMode::Edit, allowedFields: self::FIELDS)->toArray() : null];
    }

    /**
     * @return list<array{locale:string,key:string,max:int,label:string}>
     */
    public function translationFields(): array
    {
        $fields = [];
        foreach ($this->locales->codes() as $locale) {
            foreach (['name' => 255, 'description' => 2000] as $key => $max) {
                $fields[] = ['locale' => $locale, 'key' => $key, 'max' => $max, 'label' => __('collection.'.$key)];
            }
        }

        return $fields;
    }

    /**
     * @return array<string,mixed>
     */
    public function translations(ItemCollection $row): array
    {
        $result = [];
        foreach ($this->translationFields() as $field) {
            $result[$field['locale']][$field['key']] = $row->getTranslation($field['key'], $field['locale'], useFallback: false);
        }

        return $result;
    }

    /**
     * @return array<string,mixed>
     */
    public function edit(ItemCollection $row): array
    {
        $values = $row->only(self::FIELDS);
        foreach (InventoryMedia::FIELDS as $field) {
            $values[$field] = $this->media->url($row, $field) !== null ? 'keep' : null;
        }

        return $values;
    }

    /**
     * @param  array<string,mixed>  $input
     * @return array<string,mixed>
     */
    public function validate(Organization $org, ItemCollection $row, array $input): array
    {
        $rules = [
            'name' => [$row->exists ? 'sometimes' : 'required', 'required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:255', Rule::unique(ItemCollection::class, 'code')->where('organization_id', $org->id)->ignore($row->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'icon' => ['sometimes', 'required', 'string', 'max:128', 'regex:/^[a-z0-9][a-z0-9-]*(?::[a-z0-9][a-z0-9-]*)?$/D'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'is_active' => ['sometimes', 'required', 'boolean'],
            'translations' => ['sometimes', 'array:'.implode(',', $this->locales->codes())],
            ...InventoryMedia::rules($row->exists),
        ];
        foreach ($this->locales->codes() as $locale) {
            $rules["translations.$locale"] = ['sometimes', 'array:name,description'];
        }
        foreach ($this->translationFields() as $field) {
            $rules['translations.'.$field['locale'].'.'.$field['key']] = ['nullable', 'string', 'max:'.$field['max']];
        }

        return Validator::make($input, $rules)->validate();
    }
}
