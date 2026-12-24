<?php

namespace App\Services\SystemSettings;

use App\Enums\SystemSettings\ReferenceSort;
use App\Enums\SystemSettings\SystemSettingsSection;
use App\Models\General\Icon;
use App\Models\General\UnitOfMeasurement;
use App\Models\General\UnitOfMeasurementType;
use App\Services\LocaleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\LocalizationData\Models\Currency;

final readonly class ReferenceDirectory
{
    public function __construct(private LocaleService $locales, private ReferenceFields $fields) {}

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function read(SystemSettingsSection $section, string $search, ReferenceSort $sort, bool $canEdit, bool $canSelectUnitType): LengthAwarePaginator
    {
        if ($section === SystemSettingsSection::Appearance) {
            throw new \InvalidArgumentException('Not a reference directory.');
        }

        $query = $section->model()::query();
        if ($section === SystemSettingsSection::Units) {
            $query->with('unitType');
        }

        if ($search !== '') {
            $columns = match ($section) {
                SystemSettingsSection::Countries => ['name', 'code', 'iso3', 'capital', 'phone_code'],
                SystemSettingsSection::Currencies => ['name', 'code', 'sign'],
                SystemSettingsSection::UnitTypes => ['name', 'code'],
                SystemSettingsSection::Units => ['name', 'short_name', 'unit_type'],
                SystemSettingsSection::Icons => ['name'],
            };
            if ($section !== SystemSettingsSection::Icons) {
                foreach ($this->locales->codes() as $locale) {
                    foreach (['name', 'friendly_name', ...($section === SystemSettingsSection::Units ? ['short_name'] : []), ...($section === SystemSettingsSection::Countries ? ['capital'] : [])] as $field) {
                        $columns[] = 'translations->'.$locale.'->'.$field;
                        $columns[] = 'translations->'.$field.'->'.$locale;
                    }
                }
            }

            $query->where(function (Builder $query) use ($columns, $search): void {
                $pattern = '%'.addcslashes($search, '\\%_').'%';
                foreach ($columns as $column) {
                    $query->orWhere($column, 'ilike', $pattern);
                }
            });
        }

        if ($sort === ReferenceSort::Newest || $sort === ReferenceSort::Oldest) {
            $query->orderBy('created_at', $sort === ReferenceSort::Newest ? 'desc' : 'asc');
        } else {
            $direction = $sort === ReferenceSort::NameDesc ? 'desc' : 'asc';
            if ($section === SystemSettingsSection::Icons) {
                $query->orderBy('name', $direction);
            } else {
                $locale = $this->locales->resolve(app()->getLocale());
                $fallback = $this->locales->resolve(config('app.fallback_locale'));
                $expressions = [];
                $bindings = [];
                foreach (array_unique([$locale, $fallback]) as $language) {
                    foreach (['friendly_name', 'name'] as $field) {
                        $expressions[] = "NULLIF(translations->CAST(? AS text)->>CAST(? AS text), '')";
                        $expressions[] = "NULLIF(translations->CAST(? AS text)->>CAST(? AS text), '')";
                        array_push($bindings, $language, $field, $field, $language);
                    }
                }
                $query->orderByRaw('COALESCE('.implode(', ', $expressions).', name) '.$direction, $bindings);
            }
        }

        return $query->orderBy('id', $sort === ReferenceSort::Newest ? 'desc' : 'asc')->paginate(24)
            ->appends(['search' => $search, 'sort' => $sort->value])
            ->through(fn (Model $row) => [
                ...$this->present($row),
                ...($canEdit ? ['edit' => $this->fields->values($section, $row, $canSelectUnitType)] : []),
            ]);
    }

    /** @return array<string, mixed> */
    private function present(Model $row): array
    {
        $id = (int) $row->getKey();

        return match (true) {
            $row instanceof Country => [
                'id' => $id, 'name' => $row->translated_name, 'flag' => $row->code, 'code' => $row->code,
                'details' => ['iso3' => $row->iso3, 'numeric_code' => $row->numeric_code, 'capital' => $row->translated_capital, 'phone_code' => $row->phone_code],
                'active' => $row->is_active,
            ],
            $row instanceof Currency => [
                'id' => $id, 'name' => $row->translated_name, 'code' => $row->code, 'icon' => $row->icon ?: 'coins',
                'details' => ['sign' => $row->sign],
            ],
            $row instanceof UnitOfMeasurementType => [
                'id' => $id, 'name' => $row->translated_name, 'code' => $row->code, 'icon' => $row->icon,
                'description' => $row->translated_description, 'active' => $row->is_active,
            ],
            $row instanceof UnitOfMeasurement => [
                'id' => $id, 'name' => $row->translated_name, 'code' => $row->translated_short_name, 'icon' => $row->icon ?: 'ruler',
                'details' => ['unit_type' => $row->unitType->translated_name ?? $row->unit_type],
            ],
            $row instanceof Icon => [
                'id' => $id, 'name' => $row->name, 'icon' => $row->name,
            ],
            default => throw new \LogicException('Unexpected reference model.'),
        };
    }
}
