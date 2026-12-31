<?php

namespace App\Services\Persons;

use App\Models\General\Person;
use App\Services\Inventory\InventoryMedia;
use App\Services\LocaleService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

final readonly class PersonFields
{
    public function __construct(private LocaleService $locales) {}

    /** @return list<array{locale: string, key: string, max: int, label: string}> */
    public function translations(): array
    {
        $fields = [];
        foreach ($this->locales->codes() as $locale) {
            foreach (Person::NAME_FIELDS as $field) {
                $fields[] = ['locale' => $locale, 'key' => $field, 'max' => 255, 'label' => __('person.'.$field)];
            }
        }

        return $fields;
    }

    /** @return array<string, array<string, string|null>> */
    public function translationValues(Person $person): array
    {
        $values = [];
        foreach ($this->translations() as $field) {
            $value = $person->getTranslation($field['key'], $field['locale'], useFallback: false);
            $values[$field['locale']][$field['key']] = is_string($value) ? $value : null;
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function validate(array $input, bool $existing): array
    {
        $required = $existing ? ['sometimes', 'required'] : ['required'];
        $rules = [
            'first_name' => [...$required, 'string', 'max:255'],
            'last_name' => [...$required, 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'translations' => ['sometimes', 'array:'.implode(',', $this->locales->codes())],
            ...Arr::only(InventoryMedia::rules($existing), ['image']),
        ];
        foreach ($this->locales->codes() as $locale) {
            $rules["translations.$locale"] = ['sometimes', 'array:'.implode(',', Person::NAME_FIELDS)];
            foreach (Person::NAME_FIELDS as $field) {
                $rules["translations.$locale.$field"] = ['nullable', 'string', 'max:255'];
            }
        }

        return Validator::make($input, $rules, [], array_combine(Person::NAME_FIELDS, array_map(fn ($field) => __('person.'.$field), Person::NAME_FIELDS)))->validate();
    }
}
