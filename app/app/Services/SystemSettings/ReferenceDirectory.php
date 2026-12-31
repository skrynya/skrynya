<?php

namespace App\Services\SystemSettings;

use App\Enums\Directories\DirectorySort;
use App\Enums\SystemSettings\SystemSettingsSection;
use App\Models\General\Icon;
use App\Models\General\UnitOfMeasurement;
use App\Models\General\UnitOfMeasurementType;
use App\Services\Search\DirectorySearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\LocalizationData\Models\Currency;

final readonly class ReferenceDirectory
{
    public function __construct(private ReferenceFields $fields) {}

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function read(SystemSettingsSection $section, string $search, DirectorySort $sort, bool $canEdit, bool $canSelectUnitType, ?int $perPage = null, ?\Closure $present = null): LengthAwarePaginator
    {
        return $this->query($section, $search, $sort)->paginate($perPage ?? 24)
            ->appends(['search' => $search, 'sort' => $sort->value])
            ->through($present ?? fn (Model $row) => [
                ...$this->present($row),
                ...($canEdit ? ['edit' => $this->fields->values($section, $row, $canSelectUnitType)] : []),
            ]);
    }

    /** @return Builder<Model> */
    public function query(SystemSettingsSection $section, string $search, DirectorySort $sort, bool $withUnitType = true): Builder
    {
        if (! $section->isReference()) {
            throw new \InvalidArgumentException('Not a reference directory.');
        }

        $configure = fn (Builder $query) => $this->configure($query, $section, $sort, $withUnitType);
        $model = $section->model();

        return DirectorySearch::apply($configure($model::query()), $search);
    }

    /**
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    private function configure(Builder $query, SystemSettingsSection $section, DirectorySort $sort, bool $withUnitType): Builder
    {
        if ($withUnitType && $section === SystemSettingsSection::Units) {
            $query->with('unitType:id,name,translations');
        }

        if ($sort->isDate()) {
            $query->orderBy('created_at', $sort->direction());
        } else {
            $direction = $sort->direction();
            if ($section === SystemSettingsSection::Icons) {
                $query->orderBy('name', $direction);
            } else {
                /** @var Builder<Country|Currency|UnitOfMeasurement|UnitOfMeasurementType> $translated */
                $translated = $query;
                $translated->orderByTranslation(['friendly_name', 'name'], $direction, baseColumn: 'name');
            }
        }

        return $query->orderBy('id', $sort === DirectorySort::Newest ? 'desc' : 'asc');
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
