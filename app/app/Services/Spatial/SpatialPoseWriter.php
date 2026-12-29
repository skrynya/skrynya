<?php

namespace App\Services\Spatial;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Storage\Equipment;
use App\Models\Storage\Shelf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;
use Skrynya\Laravel\Shortflake\Shortflake;

final class SpatialPoseWriter
{
    public static function epoch(): string
    {
        return (string) DB::table('layout_epochs')->where('id', 1)->value('epoch');
    }

    /** Caller locks the organization and resolves an authorized actual surface. */
    public function save(Organization $org, PermissionSet $permissions, Equipment|Shelf $surface, array $input): void
    {
        $data = Validator::make($input, [
            'epoch' => ['required', 'string', 'max:64'], 'key' => ['required', 'regex:/^(container|item_equipment|item_shelf):[0-9]+$/D'],
            'generation' => ['nullable', 'string', 'max:64'], 'revision' => ['nullable', 'string', 'max:64'],
            'clear' => ['sometimes', 'boolean'],
            'x' => ['required_unless:clear,true', 'nullable', 'integer', 'between:0,10000'], 'z' => ['required_unless:clear,true', 'nullable', 'integer', 'between:0,10000'],
            'yaw' => ['required_unless:clear,true', 'nullable', 'integer', 'in:0,90,180,270'], 'pitch' => ['required_unless:clear,true', 'nullable', 'integer', 'in:0,90,180,270'],
            'yMm' => ['required_unless:clear,true', 'nullable', 'integer', 'between:0,10000'],
        ])->validate();
        if ($data['epoch'] !== self::epoch()) {
            $this->conflict();
        }
        [$kind, $id] = explode(':', $data['key'], 2);
        Validator::make(['id' => $id], ['id' => [new ShortflakeId]])->validate();
        $id = (int) $id;
        if ($kind === 'container') {
            abort_unless($permissions->allows(PermissionNames::CONTAINERS_VIEW, PermissionNames::CONTAINERS_EDIT), 403);
            abort_unless($surface->containers()->where('organization_id', $org->id)->whereNull('parent_container_id')->whereKey($id)->lockForUpdate()->first() !== null, 404);
        } else {
            abort_unless($permissions->allows(PermissionNames::ITEMS_VIEW, PermissionNames::ITEMS_EDIT), 403);
            abort_unless($kind === ($surface instanceof Shelf ? 'item_shelf' : 'item_equipment'), 404);
            $pivot = $surface->items()->newPivotQuery()->where('organization_id', $org->id)->where('id', $id)->lockForUpdate()->first();
            abort_unless($pivot !== null, 404);
            abort_if(($pivot->serial_number_id !== null || $pivot->bundle_instance_id !== null) && ! $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW), 403);
        }
        $column = $kind.'_id';
        $query = DB::table('layout_positions')->where('organization_id', $org->id)->where($column, $id);
        $existing = $query->lockForUpdate()->first();
        if (($data['revision'] ?? null) !== ($existing->revision ?? null) || ($data['generation'] ?? null) !== ($existing->generation ?? null)) {
            $this->conflict();
        }
        if ($data['clear'] ?? false) {
            if ($existing) {
                $query->delete();
            }

            return;
        }
        $values = ['x' => $data['x'], 'z' => $data['z'], 'yaw' => $data['yaw'], 'y_mm' => $data['yMm'], 'pitch' => $data['pitch'], 'revision' => (string) Str::uuid()];
        if ($existing) {
            $query->update($values);
        } else {
            DB::table('layout_positions')->insert([...$values, $column => $id, 'organization_id' => $org->id, 'id' => app(Shortflake::class)->next(), 'generation' => (string) Str::uuid()]);
        }
    }

    private function conflict(): never
    {
        throw ValidationException::withMessages(['layout' => __('equipment.layout_conflict')]);
    }
}
