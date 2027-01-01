<?php

namespace App\Services\SerialNumbers;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Items\SerialNumberStatus;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Services\Inventory\InventoryMedia;
use App\Services\Items\ItemAttributeValues;
use App\Services\Measurements\DimensionFields;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class SerialFields
{
    public const array EDITABLE_STATUSES = [SerialNumberStatus::AVAILABLE, SerialNumberStatus::MAINTENANCE, SerialNumberStatus::RETIRED];

    public function __construct(private FormSchemaBuilder $builder, private ItemAttributeValues $attributes, private InventoryMedia $media) {}

    /** @return Collection<int,Item> */
    public function items(Organization $org, bool $related = false): Collection
    {
        return Item::query()->forOrganization($org)
            ->whereHas('itemType', fn ($query) => $query->where('extra->requires_serial_number', true))
            ->when($related, fn ($query) => $query->with(['categories:id', 'tags:id', 'itemType']))
            ->orderByTranslation('name')->orderBy('id')->get(['id', 'organization_id', 'name', 'translations', 'image', 'item_type_id']);
    }

    /** @return Collection<int,CustomAttribute> */
    public function definitions(Organization $org, PermissionSet $permissions): Collection
    {
        return $permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW)
            ? $this->attributes->definitions($org)->filter(fn (CustomAttribute $row) => $row->code !== 'image')
            : new Collection;
    }

    /** @param Collection<int,CustomAttribute> $definitions
     * @return Collection<int,CustomAttribute>
     */
    public function applicable(Item $item, Collection $definitions): Collection
    {
        return $definitions->filter(fn (CustomAttribute $attribute) => $this->attributes->applies($attribute, array_values(array_map('intval', $item->categories->modelKeys())), array_values(array_map('intval', $item->tags->modelKeys())), $item->itemType));
    }

    /** @param Collection<int,Item> $items
     * @param  Collection<int,CustomAttribute>  $definitions
     * @return array<string,mixed>
     */
    public function schema(FormMode $mode, Collection $items, Collection $definitions, ?SerialNumber $serial = null): array
    {
        $schema = $this->builder->build(SerialNumber::class, $mode)->toArray();
        foreach ($schema['fields'] as &$field) {
            if ($field['key'] === 'item_id') {
                $field['options'] = $items->map(fn (Item $item) => ['value' => $item->id, 'label' => $item->translated_name, 'disabled' => false])->values()->all();
                $field['props']['optionAvatars'] = $items->map(fn (Item $item) => ['value' => $item->id, 'image' => $this->media->url($item, 'image')])->values()->all();
                $field['readOnly'] = $serial !== null;
            }
            if ($field['key'] === 'status') {
                $statuses = self::EDITABLE_STATUSES;
                if ($serial?->is_attached || ($serial !== null && ! in_array($serial->status, $statuses, true))) {
                    $statuses = [$serial->status];
                    $field['readOnly'] = true;
                }
                $field['options'] = array_map(fn (SerialNumberStatus $status) => ['value' => $status->value, 'label' => __('item.serial_status.'.$status->value), 'disabled' => false], $statuses);
            }
        }
        unset($field);
        // Fields are optional overrides on each physical serial, not required item metadata.
        $eligible = [];
        if ($definitions->isNotEmpty()) {
            foreach ($items as $item) {
                foreach ($this->applicable($item, $definitions) as $attribute) {
                    $eligible[$attribute->code][] = $item->id;
                }
            }
        }
        foreach ($this->attributes->fields($definitions, [], manual: true) as $field) {
            $code = substr($field['key'], strlen(ItemAttributeValues::PREFIX));
            if (! isset($eligible[$code])) {
                continue;
            }
            if ($serial === null) {
                $field['props']['visibleWhenAny'] = ['item_id' => $eligible[$code]];
            }
            $schema['fields'][] = $field;
        }

        return $schema;
    }

    /** @param Collection<int,CustomAttribute> $definitions
     * @return array<string,mixed>
     */
    public function edit(SerialNumber $serial, Collection $definitions): array
    {
        return ['item_id' => $serial->item_id, 'serial_number' => $serial->serial_number, 'status' => $serial->status->value,
            'image' => $serial->image === null ? null : 'keep', 'dimension' => DimensionFields::values($serial->dimension),
            ...$this->attributes->values($serial, $definitions)];
    }

    /** @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function validate(Organization $org, SerialNumber $serial, array $input): array
    {
        return Validator::make($input, [
            'item_id' => [$serial->exists ? 'sometimes' : 'required', 'required', new ShortflakeId],
            'serial_number' => [$serial->exists ? 'sometimes' : 'required', 'required', 'string', 'max:255',
                Rule::unique(SerialNumber::class, 'serial_number')->where('organization_id', $org->id)->ignore($serial)],
            'status' => ['sometimes', 'required', Rule::enum(SerialNumberStatus::class)],
            'image' => InventoryMedia::rules($serial->exists)['image'],
            'attributes' => ['sometimes', 'array'],
            ...DimensionFields::rules(),
        ])->validate();
    }
}
