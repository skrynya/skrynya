<?php

namespace App\Services\Spatial;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Room\Room;
use App\Models\Storage\Container;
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

    /**
     * Caller locks the organization and resolves an authorized actual surface.
     *
     * @param  array<string,mixed>  $input
     */
    public function save(Organization $org, PermissionSet $permissions, Equipment|Shelf|Container|Room $surface, array $input): void
    {
        $positionRules = array_key_exists('selected', $input) ? ['nullable'] : ['required_unless:clear,true', 'nullable'];
        $data = Validator::make($input, [
            'epoch' => ['required', 'string', 'max:64'], 'key' => ['required', 'regex:/^(container|equipment|item_equipment|item_shelf|item_container|item_room):[0-9]+$/D'],
            'generation' => ['nullable', 'string', 'max:64'], 'revision' => ['nullable', 'string', 'max:64'],
            'clear' => ['sometimes', 'boolean'], 'selected' => ['sometimes', 'required', 'boolean'],
            'x' => [...$positionRules, 'integer', 'between:0,10000'], 'z' => [...$positionRules, 'integer', 'between:0,10000'],
            'yaw' => [...$positionRules, 'integer', 'in:0,90,180,270'], 'pitch' => [...$positionRules, 'integer', 'in:0,90,180,270'],
            'yMm' => [...$positionRules, 'integer', 'between:0,10000'],
        ])->validate();
        if ($data['epoch'] !== self::epoch()) {
            $this->conflict();
        }
        [$kind, $id] = explode(':', $data['key'], 2);
        Validator::make(['id' => $id], ['id' => [new ShortflakeId]])->validate();
        $id = (int) $id;
        if ($kind === 'container') {
            abort_unless($permissions->allows(PermissionNames::CONTAINERS_VIEW, PermissionNames::CONTAINERS_EDIT), 403);
            $children = $surface instanceof Container ? $surface->children() : $surface->containers()->whereNull('parent_container_id');
            abort_unless($children->where('organization_id', $org->id)->whereKey($id)->lockForUpdate()->first() !== null, 404);
        } elseif ($kind === 'equipment') {
            abort_unless($permissions->allows(PermissionNames::EQUIPMENTS_VIEW, PermissionNames::EQUIPMENTS_EDIT), 403);
            abort_unless($surface instanceof Room && $surface->equipments()->where('organization_id', $org->id)->whereKey($id)->lockForUpdate()->first() !== null, 404);
        } else {
            abort_unless($permissions->allows(PermissionNames::ITEMS_VIEW, PermissionNames::ITEMS_EDIT), 403);
            abort_unless($kind === match (true) {
                $surface instanceof Container => 'item_container',
                $surface instanceof Room => 'item_room',
                $surface instanceof Shelf => 'item_shelf',
                default => 'item_equipment',
            }, 404);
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
        if (array_key_exists('selected', $data)) {
            if (! $data['selected']) {
                $query->delete();
            } elseif (! $existing) {
                DB::table('layout_positions')->insert([$column => $id, 'organization_id' => $org->id, 'id' => app(Shortflake::class)->next()]);
            }

            return;
        }
        if ($data['clear'] ?? false) {
            if ($existing) {
                // Reset only the coordinates. The row itself is explicit scene membership.
                $query->update(['x' => null, 'z' => null, 'yaw' => null, 'y_mm' => 0, 'pitch' => 0, 'revision' => (string) Str::uuid()]);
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
