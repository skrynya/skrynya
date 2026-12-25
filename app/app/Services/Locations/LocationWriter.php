<?php

namespace App\Services\Locations;

use App\Models\Location\Location;
use App\Services\Inventory\InventoryMedia;
use App\Services\Inventory\InventoryMediaChanges;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Throwable;

final readonly class LocationWriter
{
    public function __construct(private LocationFields $fields, private InventoryMedia $media) {}

    public function save(Organization $organization, array $input, ?int $id = null, bool $partial = false): Location
    {
        $mediaChanges = new InventoryMediaChanges($this->media);
        try {
            $location = DB::transaction(function () use ($organization, $input, $id, $partial, $mediaChanges): Location {
                $location = $id === null
                    ? (new Location)->organization()->associate($organization)
                    : Location::query()->forOrganization($organization)->lockForUpdate()->findOrFail($id);
                $data = $this->fields->validate($organization, $input, $id === null ? null : $location, partial: $partial);
                $values = $data['values'];
                $location->fill(array_diff_key($values, array_flip(InventoryMedia::FIELDS)));
                // Assign a Shortflake ID before writing images; all changes are transactional.
                $location->save();
                $mediaChanges->apply($location, $values);
                $location->mergeTranslations($data['translations'] ?? []);
                $location->save();

                return $location;
            });
        } catch (Throwable $exception) {
            $mediaChanges->rollback();
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['values.code' => __('location.duplicate')]);
            }
            throw $exception;
        }
        $mediaChanges->commit();

        return $location;
    }

    public function delete(Organization $organization, int $id): void
    {
        $location = DB::transaction(function () use ($organization, $id): Location {
            $location = Location::query()->forOrganization($organization)->lockForUpdate()->findOrFail($id);
            if ($location->isInUse()) {
                throw ValidationException::withMessages(['location' => __('location.in_use')]);
            }
            $location->delete();

            return $location;
        });
        $this->media->removeAll($location);
    }
}
