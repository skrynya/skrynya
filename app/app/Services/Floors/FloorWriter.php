<?php

namespace App\Services\Floors;

use App\Models\Floor\Floor;
use App\Models\Location\Location;
use App\Services\Inventory\InventoryMedia;
use App\Services\Inventory\InventoryMediaChanges;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;
use Throwable;

final readonly class FloorWriter
{
    public function __construct(private InventoryMedia $media, private FloorTranslations $translations) {}

    public function create(Organization $organization, int $location, array $input): Floor
    {
        return $this->save($organization, [...$input, 'location_id' => $location]);
    }

    public function save(Organization $organization, array $input, ?int $id = null, bool $partial = false): Floor
    {
        $mediaChanges = new InventoryMediaChanges($this->media);
        try {
            $floor = DB::transaction(function () use ($organization, $input, $id, $partial, $mediaChanges): Floor {
                $floor = $id === null ? (new Floor)->organization()->associate($organization)
                    : Floor::query()->forOrganization($organization)->lockForUpdate()->findOrFail($id);
                if ($partial && $floor->exists) {
                    $input = ['location_id' => $floor->location_id, 'floor_number' => $floor->floor_number, ...$input];
                }
                $parentId = Validator::make($input, ['location_id' => ['required', new ShortflakeId]])->validate()['location_id'];
                $parent = Location::query()->forOrganization($organization)->lockForUpdate()->findOrFail($parentId);
                if ($floor->exists && $floor->location_id !== $parent->id && $floor->isInUse()) {
                    throw ValidationException::withMessages(['location_id' => __('floor.move_in_use')]);
                }
                $rules = [
                    'floor_number' => ['required', 'integer', 'between:-100,1000', Rule::unique(Floor::class, 'floor_number')->where('location_id', $parent->id)->ignore($id)],
                    'display_label' => ['nullable', 'string', 'max:100'],
                    ...$this->translations->rules(),
                ];
                $rules = [...$rules, ...InventoryMedia::rules($floor->exists)];
                $values = Validator::make($input, $rules)->validate();
                $floor->fill(array_diff_key($values, array_flip([...InventoryMedia::FIELDS, 'translations'])));
                $floor->mergeTranslations($values['translations'] ?? []);
                $floor->location()->associate($parent);
                $floor->save();
                $mediaChanges->apply($floor, $values);
                $floor->save();

                return $floor;
            });
        } catch (Throwable $exception) {
            $mediaChanges->rollback();
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['floor_number' => __('location.floor_duplicate')]);
            }

            throw $exception;
        }
        $mediaChanges->commit();

        return $floor;
    }

    public function delete(Organization $organization, int $id): void
    {
        $floor = DB::transaction(function () use ($organization, $id): Floor {
            $floor = Floor::query()->forOrganization($organization)->lockForUpdate()->findOrFail($id);
            if ($floor->isInUse()) {
                throw ValidationException::withMessages(['floor' => __('floor.in_use')]);
            }
            $floor->delete();

            return $floor;
        });
        $this->media->removeAll($floor);
    }
}
