<?php

namespace App\Services\Rooms;

use App\Models\Room\Room;
use App\Services\Inventory\InventoryIcons;
use App\Services\Inventory\InventoryMedia;
use App\Services\LocaleService;
use App\Services\Measurements\DimensionFields;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;

final readonly class RoomFields
{
    public function __construct(private LocaleService $locales, private FormSchemaBuilder $builder) {}

    /** @return array<string,mixed> */
    public static function input(Request $request): array
    {
        // Raw extra data is not a public write field; validation is still authoritative.
        return $request->only(array_diff((new Room)->getFillable(), ['extra']));
    }

    /**
     * @param  array<array-key,array<string,mixed>>  $floors
     * @return array<string,mixed>
     */
    public function schema(FormMode $mode, array $floors): array
    {
        $schema = $this->builder->build(Room::class, $mode, context: ['floors' => $floors])->toArray();
        foreach ($schema['fields'] as &$field) {
            if ($field['key'] === 'floor_id') {
                $field['props']['optionAvatars'] = array_map(fn ($floor) => ['value' => $floor['id'], 'icon' => InventoryIcons::for('floor'), 'image' => $floor['image']], $floors);
            }
        }
        unset($field);

        return $schema;
    }

    /** @return array<array-key,mixed> */
    public function translationFields(): array
    {
        $fields = [];
        foreach ($this->locales->codes() as $locale) {
            foreach (['friendly_name' => 255, 'description' => 2000] as $key => $max) {
                $fields[] = ['locale' => $locale, 'key' => $key, 'max' => $max, 'label' => __($key === 'friendly_name' ? 'room.name' : 'location.fields.description')];
            }
        }

        return $fields;
    }

    /** @return array<string,mixed> */
    public function translationValues(Room $room): array
    {
        $values = [];
        foreach ($this->translationFields() as $field) {
            $value = $room->getTranslation($field['key'], $field['locale'], useFallback: false);
            $values[$field['locale']][$field['key']] = is_string($value) ? $value : null;
        }

        return $values;
    }

    /** @return array<string,mixed> */
    public function editValues(Room $room): array
    {
        $values = $room->only(array_diff($room->getFillable(), [...InventoryMedia::FIELDS, 'dimension', 'translations', 'extra']));
        foreach (InventoryMedia::FIELDS as $field) {
            $values[$field] = $room->getAttribute($field) ? 'keep' : null;
        }
        $values['dimension'] = DimensionFields::values($room->dimension);

        return $values;
    }

    /** @return array<string,mixed> */
    public function rules(Room $room, int $floor): array
    {
        $rules = [
            'friendly_name' => ['required', 'string', 'max:255'],
            'room_number' => ['nullable', 'integer', 'between:0,1000000', Rule::unique(Room::class, 'room_number')->where('floor_id', $floor)->ignore($room->id)],
            'url' => ['nullable', 'string', 'max:255', 'alpha_dash:ascii', Rule::unique(Room::class, 'url')->ignore($room->id)],
            'icon' => ['required', 'string', 'max:128', 'regex:/^[a-z0-9][a-z0-9-]*(?::[a-z0-9][a-z0-9-]*)?$/D'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'required', 'boolean'],
            'is_default' => ['sometimes', 'required', 'boolean'],
            ...DimensionFields::rules(),
            'translations' => ['sometimes', 'array:'.implode(',', $this->locales->codes())],
            ...InventoryMedia::rules($room->exists),
        ];
        foreach ($this->locales->codes() as $locale) {
            $rules['translations.'.$locale] = ['sometimes', 'array:friendly_name,description'];
        }
        foreach ($this->translationFields() as $field) {
            $rules['translations.'.$field['locale'].'.'.$field['key']] = ['nullable', 'string', 'max:'.$field['max']];
        }

        return $rules;
    }
}
