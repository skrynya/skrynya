<?php

namespace App\Services\Catalog;

use App\Models\Items\ItemType;
use App\Models\Storage\ContainerType;
use App\Models\Storage\EquipmentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

final class CatalogTypeFields
{
    public const array ITEM_FLAGS = [
        'is_physical', 'allows_fractional_quantity', 'requires_serial_number',
        'requires_expiration_date', 'requires_parent', 'can_contain_items',
        'supports_bundle_components', 'can_attach_to_storage_locations',
    ];

    /** @return list<string> */
    public static function flags(Model $row): array
    {
        return match (true) {
            $row instanceof ItemType => ['is_active', ...self::ITEM_FLAGS],
            $row instanceof ContainerType, $row instanceof EquipmentType => ['is_active'],
            default => [],
        };
    }

    /** @param array<string,mixed> $rules
     * @return array<string,mixed>
     */
    public static function rules(Model $row, Organization $org, array $rules): array
    {
        return [
            ...$rules,
            'code' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9][a-z0-9_-]*$/D', Rule::unique($row::class, 'code')->where('organization_id', $org->id)->ignore($row)],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'translations.*' => ['sometimes', Rule::array(['name', 'description'])],
            'translations.*.description' => ['nullable', 'string', 'max:2000'],
            ...array_fill_keys(self::flags($row), ['sometimes', 'boolean']),
        ];
    }

    /** @return array<string,list<string>> */
    public static function filterRules(CatalogKind $kind): array
    {
        return [
            ...($kind->isType() ? ['status' => ['nullable', 'in:active,inactive']] : []),
            ...($kind === CatalogKind::ItemTypes ? ['physical' => ['nullable', 'in:yes,no'], 'bundle' => ['nullable', 'in:yes,no']] : []),
        ];
    }

    /** @param Builder<covariant Model> $query
     * @param  array<string,mixed>  $filters
     */
    public static function filter(Builder $query, CatalogKind $kind, array $filters): void
    {
        foreach (self::filterRules($kind) as $key => $_) {
            if (($filters[$key] ?? null) === null) {
                continue;
            }
            $column = match ($key) {
                'status' => 'is_active',
                'physical' => 'is_physical',
                'bundle' => 'supports_bundle_components',
                default => throw new \LogicException('Unknown type filter.'),
            };
            $query->where($column, in_array($filters[$key], ['active', 'yes'], true));
        }
    }

    /** @param array<string,mixed> $data */
    public static function apply(ItemType|ContainerType|EquipmentType $row, array $data): void
    {
        foreach (self::flags($row) as $flag) {
            if (! array_key_exists($flag, $data) || (bool) $data[$flag] === $row->getAttribute($flag)) {
                continue;
            }
            // Inventory behavior cannot be silently changed for existing stock.
            if ($flag !== 'is_active' && $row->isInUse()) {
                throw ValidationException::withMessages([$flag => __('catalog.type_in_use')]);
            }
            $row->setAttribute($flag, (bool) $data[$flag]);
        }
        if ($row instanceof ItemType && $row->supports_bundle_components && ($row->requires_serial_number || $row->requires_parent)) {
            throw ValidationException::withMessages(['supports_bundle_components' => __('item.invalid_bundle')]);
        }
    }
}
