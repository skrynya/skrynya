<?php

namespace App\Services\Vehicles;

use App\Authorization\PermissionSet;
use App\Models\Storage\Vehicle;
use App\Services\Inventory\InventoryMedia;
use App\Services\Inventory\InventoryMediaChanges;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class VehicleWriter
{
    public function __construct(private VehicleFields $fields, private InventoryMedia $media) {}

    /**
     * @param  array<string,mixed>  $input
     */
    public function save(Organization $org, PermissionSet $permissions, array $input, ?int $id = null): Vehicle
    {
        $caps = VehicleAccess::capabilities($permissions);
        $changes = new InventoryMediaChanges($this->media);
        try {
            return $changes->transaction(function () use ($org, $input, $id, $changes, $caps): Vehicle {
                $row = $id === null ? (new Vehicle)->organization()->associate($org) : Vehicle::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
                foreach (VehicleRelations::KEYS as $key => [, $cap]) {
                    abort_if(array_key_exists($key, $input) && ! $caps[$cap], 403);
                }
                $data = Validator::make($input, $this->fields->rules($row, $org))->validate();
                if (! $row->exists) {
                    $row->icon = 'car';
                }
                $row->fill(Arr::only($data, ['name', 'vin_number', 'icon', ...array_keys(VehicleRelations::KEYS)]));
                if ($row->isDirty('room_id')) {
                    $row->parking_revision = (string) Str::uuid();
                }
                $service = Arr::only($data, ['registration_plate', 'odometer_km']);
                if ($service !== []) {
                    if (isset($service['odometer_km'])) {
                        $service['odometer_km'] = (int) $service['odometer_km'];
                    }
                    $row->directory_service = array_replace($row->directory_service ?? [], $service);
                }
                $row->mergeTranslations($data['translations'] ?? []);
                $row->save();
                $changes->apply($row, $data);
                $row->save();

                return $row;
            });
        } catch (UniqueConstraintViolationException $error) {
            if (! str_contains($error->getMessage(), 'vehicles_organization_id_vin_number_unique')) {
                throw $error;
            }
            throw ValidationException::withMessages(['vin_number' => __('vehicle.duplicate_vin')]);
        }
    }
}
