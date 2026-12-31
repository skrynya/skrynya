<?php

namespace App\Services\Equipment;

use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentSection;
use App\Models\Storage\Shelf;
use App\Services\Measurements\DimensionFields;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Measurements\Thickness;

final class EquipmentStructure
{
    public static function section(Equipment $equipment, int $id, bool $lock = false): EquipmentSection
    {
        return $equipment->equipmentSections()->where('organization_id', $equipment->organization_id)->when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id);
    }

    public static function shelf(EquipmentSection $section, int $id, bool $lock = false): Shelf
    {
        return $section->shelfs()->where('organization_id', $section->organization_id)->when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id);
    }

    public static function shelfForEquipment(Equipment $equipment, int $id, bool $lock = false, ?int $sectionId = null): Shelf
    {
        if ($sectionId !== null) {
            return self::shelf(self::section($equipment, $sectionId, $lock), $id, $lock);
        }
        $sections = $equipment->equipmentSections()->where('organization_id', $equipment->organization_id)->select('id');
        $shelf = Shelf::query()->where('organization_id', $equipment->organization_id)
            ->whereIn('equipment_section_id', $sections)->with('equipmentSection')->findOrFail($id);

        // Preserve the equipment → section → shelf lock order used by web mutations.
        if ($lock) {
            return self::shelf(self::section($equipment, $shelf->equipment_section_id, true), $id, true);
        }

        return $shelf;
    }

    /** @param array<string,mixed> $input */
    public function saveSection(Equipment $equipment, array $input, ?int $id): EquipmentSection
    {
        $row = $id === null ? $equipment->equipmentSections()->make() : self::section($equipment, $id, true);
        $data = Validator::make($input, [
            'section' => ['required', 'string', 'max:100', Rule::unique('equipment_sections', 'section')->where('equipment_id', $equipment->id)->ignore($row->id)],
            'friendly_name' => ['nullable', 'string', 'max:255'],
            ...$this->sizeRules(),
        ])->validate();
        $row->organization_id = $equipment->organization_id;
        $row->fill(Arr::only($data, ['section', 'friendly_name', 'dimension']));
        $this->thickness($row, $data);
        $row->save();

        return $row;
    }

    /** @param array<string,mixed> $input */
    public function saveShelf(EquipmentSection $section, array $input, ?int $id): Shelf
    {
        $row = $id === null ? $section->shelfs()->make() : self::shelf($section, $id, true);
        $data = Validator::make($input, [
            'order_position' => ['required', 'integer', 'between:1,10000', Rule::unique('shelfs', 'order_position')->where('equipment_section_id', $section->id)->ignore($row->id)],
            ...$this->sizeRules(), ...ShelfWalls::rules(),
        ])->validate();
        $row->organization_id = $section->organization_id;
        $row->fill(Arr::only($data, ['order_position', 'dimension']));
        $this->thickness($row, $data);
        ShelfWalls::apply($row, $data);
        $row->save();

        return $row;
    }

    public function deleteSection(EquipmentSection $row): void
    {
        if ($row->shelfs()->exists()) {
            throw ValidationException::withMessages(['section' => __('equipment.in_use')]);
        }
        $row->delete();
    }

    public function deleteShelf(Shelf $row): void
    {
        if ($row->items()->exists() || $row->containers()->exists() || $row->serialNumbers()->exists()) {
            throw ValidationException::withMessages(['shelf' => __('equipment.in_use')]);
        }
        $row->delete();
    }

    /** @return array<string,mixed> */
    private function sizeRules(): array
    {
        return [...DimensionFields::rules(), 'thickness_mm' => ['nullable', 'numeric', 'between:0.1,1000', 'decimal:0,4']];
    }

    /** @param array<string,mixed> $data */
    private function thickness(EquipmentSection|Shelf $row, array $data): void
    {
        if (array_key_exists('thickness_mm', $data)) {
            $row->thickness = $data['thickness_mm'] === null ? null : new Thickness($data['thickness_mm'], 'mm');
        }
    }
}
