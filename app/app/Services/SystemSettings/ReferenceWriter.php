<?php

namespace App\Services\SystemSettings;

use App\Enums\SystemSettings\SystemSettingsSection;
use App\Models\General\Icon;
use App\Models\General\UnitOfMeasurement;
use App\Models\General\UnitOfMeasurementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\LocalizationData\Models\Currency;

final readonly class ReferenceWriter
{
    public function __construct(private ReferenceFields $fields) {}

    /** @param array<string, mixed> $input */
    public function createIcon(array $input): void
    {
        $icon = new Icon;
        $data = $this->fields->validate(SystemSettingsSection::Icons, $icon, $input, false);

        try {
            $icon->fill($data['values'])->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['values.name' => __('validation.unique', ['attribute' => __('system_settings.fields.name')])]);
        }
    }

    /** @param array<string, mixed> $input */
    public function update(SystemSettingsSection $section, int $id, array $input, bool $canSelectUnitType): void
    {
        DB::transaction(function () use ($section, $id, $input, $canSelectUnitType): void {
            $row = $section->model()::query()->lockForUpdate()->findOrFail($id);
            $data = $this->fields->validate($section, $row, $input, $canSelectUnitType);
            $values = $data['values'];

            if ($row instanceof UnitOfMeasurementType && isset($values['code']) && $values['code'] !== $row->code && $this->inUse($section, $row)) {
                throw ValidationException::withMessages(['values.code' => __('system_settings.in_use')]);
            }

            if ($row instanceof UnitOfMeasurement && array_key_exists('unit_of_measurement_type_id', $values)) {
                $typeId = $values['unit_of_measurement_type_id'];
                if ((int) $typeId !== (int) $row->unit_of_measurement_type_id) {
                    if ($this->inUse($section, $row) || $typeId === null) {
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

            $row->fill($values);

            if ($row instanceof Country || $row instanceof Currency || $row instanceof UnitOfMeasurementType || $row instanceof UnitOfMeasurement) {
                foreach ($data['translations'] ?? [] as $locale => $translations) {
                    foreach ($translations as $key => $value) {
                        $row->setTranslation($key, $locale, $value);
                    }
                }
            }

            $row->save();
        });
    }

    public function delete(SystemSettingsSection $section, int $id): void
    {
        DB::transaction(function () use ($section, $id): void {
            $row = $section->model()::query()->lockForUpdate()->findOrFail($id);
            if ($this->inUse($section, $row)) {
                throw ValidationException::withMessages(['record' => __('system_settings.in_use')]);
            }

            $row->delete();
        });
    }

    private function inUse(SystemSettingsSection $section, Model $row): bool
    {
        if ($row instanceof UnitOfMeasurementType && $row->getConnection()->table('unit_of_measurements')->where('unit_type', $row->code)->exists()) {
            return true;
        }

        $references = match ($section) {
            SystemSettingsSection::Countries => ['items' => 'country_id'],
            SystemSettingsSection::Units => ['items' => 'unit_of_measurement_id', 'custom_attributes' => 'unit_of_measurement_id'],
            SystemSettingsSection::UnitTypes => ['unit_of_measurements' => 'unit_of_measurement_type_id'],
            default => [],
        };

        foreach ($references as $table => $column) {
            if ($row->getConnection()->table($table)->where($column, $row->getKey())->exists()) {
                return true;
            }
        }

        return false;
    }
}
