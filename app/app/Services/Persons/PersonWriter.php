<?php

namespace App\Services\Persons;

use App\Models\General\Person;
use App\Services\Inventory\InventoryMedia;
use App\Services\Inventory\InventoryMediaChanges;
use Illuminate\Support\Arr;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class PersonWriter
{
    public function __construct(private PersonFields $fields, private InventoryMedia $media) {}

    /** @param array<string, mixed> $input */
    public function save(Organization $org, array $input, ?int $id = null): Person
    {
        $media = new InventoryMediaChanges($this->media);

        return $media->transaction(function () use ($org, $input, $id, $media): Person {
            $person = $id === null ? (new Person)->organization()->associate($org)
                : Person::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            $values = $this->fields->validate($input, $person->exists);
            $person->fill(Arr::only($values, Person::NAME_FIELDS));
            $person->mergeTranslations($values['translations'] ?? []);
            $person->save();
            $media->apply($person, $values);
            if ($person->isDirty()) {
                $person->save();
            }

            return $person;
        });
    }
}
