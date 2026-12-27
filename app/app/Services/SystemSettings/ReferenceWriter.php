<?php

namespace App\Services\SystemSettings;

use App\Enums\SystemSettings\SystemSettingsSection;
use App\Models\General\Country;
use App\Models\General\Icon;
use App\Models\General\UnitOfMeasurement;
use App\Models\General\UnitOfMeasurementType;
use App\Models\Items\Item;
use App\Services\Items\ItemStock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\LocalizationData\Models\Currency;

final readonly class ReferenceWriter
{
    public function __construct(private ReferenceFields $fields) {}

    /** @param array<string, mixed> $input */
    public function createIcon(array $input): Icon
    {
        $icon = new Icon;
        $data = $this->fields->validate(SystemSettingsSection::Icons, $icon, $input, false);

        try {
            $icon->fill($data['values'])->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['values.name' => __('validation.unique', ['attribute' => __('system_settings.fields.name')])]);
        }

        return $icon;
    }

    /** @param array<string, mixed> $input */
    public function update(SystemSettingsSection $section, int $id, array $input, bool $canSelectUnitType): Model
    {
        return DB::transaction(function () use ($section, $id, $input, $canSelectUnitType): Model {
            $row = $section->model()::query()->lockForUpdate()->findOrFail($id);
            $data = $this->fields->validate($section, $row, $input, $canSelectUnitType);
            $values = $data['values'];

            if ($row instanceof UnitOfMeasurementType && isset($values['code']) && $values['code'] !== $row->code && $this->inUse($row)) {
                throw ValidationException::withMessages(['values.code' => __('system_settings.in_use')]);
            }

            if ($row instanceof UnitOfMeasurement && array_key_exists('unit_of_measurement_type_id', $values)) {
                $typeId = $values['unit_of_measurement_type_id'];
                if ((int) $typeId !== (int) $row->unit_of_measurement_type_id) {
                    if ($this->inUse($row) || $typeId === null) {
                        throw ValidationException::withMessages(['values.unit_of_measurement_type_id' => __('system_settings.unit_type_in_use')]);
                    }
                    $type = UnitOfMeasurementType::query()->sharedLock()->findOrFail((int) $typeId);
                    $values['unit_type'] = $type->code;
                }
            }

            if ($row instanceof UnitOfMeasurementType && array_key_exists('is_active', $values)) {
                $row->setExtraKey('is_active', (bool) $values['is_active']);
                unset($values['is_active']);
            }

            if ($row instanceof UnitOfMeasurement && array_key_exists('allows_fractional_quantity', $values) && ! (bool) $values['allows_fractional_quantity']
                && $row->allowsFractionalQuantity() && ItemStock::hasFractionalInventory(Item::query()->where('unit_of_measurement_id', $row->id))) {
                throw ValidationException::withMessages(['values.allows_fractional_quantity' => __('system_settings.unit_fractional_in_use')]);
            }

            if ($row instanceof UnitOfMeasurement && array_key_exists('allows_fractional_quantity', $values)) {
                $values['allows_fractional_quantity'] = (bool) $values['allows_fractional_quantity'];
            }

            $row->fill($values);

            if ($row instanceof Country || $row instanceof Currency || $row instanceof UnitOfMeasurementType || $row instanceof UnitOfMeasurement) {
                $row->mergeTranslations($data['translations'] ?? []);
            }

            $row->save();

            return $row;
        });
    }

    public function delete(SystemSettingsSection $section, int $id): void
    {
        DB::transaction(function () use ($section, $id): void {
            $row = $section->model()::query()->lockForUpdate()->findOrFail($id);
            if ($this->inUse($row)) {
                throw ValidationException::withMessages(['record' => __('system_settings.in_use')]);
            }

            $row->delete();
        });
    }

    private function inUse(Model $row): bool
    {
        return match (true) {
            $row instanceof Country => $row->items()->exists(),
            $row instanceof UnitOfMeasurement => $row->items()->exists() || $row->customAttributes()->exists(),
            $row instanceof UnitOfMeasurementType => $row->legacyUnits()->exists() || $row->units()->exists(),
            default => false,
        };
    }
}
