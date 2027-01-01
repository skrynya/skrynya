<?php

namespace App\Services\SerialNumbers;

use App\Authorization\PermissionSet;
use App\Enums\Directories\DirectorySort;
use App\Enums\Items\SerialNumberStatus;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Relations\InventoryMorphs;
use App\Services\Search\DirectorySearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final class SerialQuery
{
    public const array SORTS = [DirectorySort::Newest, DirectorySort::Oldest, DirectorySort::CodeAsc, DirectorySort::CodeDesc];

    public const string IMAGE = "(extra->>'image' IS NOT NULL AND extra->>'image' <> '')";

    /** @return array<string,mixed> */
    public static function filters(Request $request, Organization $org, PermissionSet $permissions): array
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::enum(DirectorySort::class)->only(self::SORTS)],
            'status' => ['nullable', Rule::enum(SerialNumberStatus::class)],
            'item_id' => ['nullable', new ShortflakeId],
            'item_ids' => ['sometimes', 'array', 'list', 'max:100'],
            'item_ids.*' => [new ShortflakeId, 'distinct'],
            'location_type' => ['nullable', Rule::in(['unassigned', ...InventoryMorphs::SERIAL_LOCATIONS])],
            'has_image' => ['nullable', 'in:yes,no'],
        ]);
        $location = $data['location_type'] ?? null;
        abort_if($location !== null && $location !== 'unassigned' && ! in_array($location, SerialAccess::locations($permissions), true), 403);
        $ids = array_map('intval', $data['item_ids'] ?? []);
        $item = isset($data['item_id']) ? (int) $data['item_id'] : null;
        $selected = $ids !== [] ? $ids : ($item === null ? [] : [$item]);
        abort_unless($selected === [] || Item::query()->forOrganization($org)->whereKey($selected)->count() === count($selected), 404);

        return ['search' => trim($data['search'] ?? ''), 'sort' => $data['sort'] ?? DirectorySort::Newest->value, 'status' => $data['status'] ?? null,
            'item_id' => $item, 'item_ids' => $ids, 'location_type' => $location, 'has_image' => $data['has_image'] ?? null];
    }

    /** @param array<string,mixed> $filters
     * @return Builder<SerialNumber>
     */
    public static function matching(Organization $org, array $filters, ?string $except = null): Builder
    {
        $query = SerialNumber::query()->forOrganization($org);
        if ($filters['search'] !== '') {
            $query->where(function (Builder $nested) use ($org, $filters): void {
                DirectorySearch::apply($nested, $filters['search'], $org->id);
                $nested->orWhereHas('item', fn (Builder $item) => $item->where('organization_id', $org->id)->whereSearchLiteral($filters['search']));
            });
        }
        if ($except !== 'status' && $filters['status'] !== null) {
            $query->where('status', $filters['status']);
        }
        if ($except !== 'item_id') {
            if ($filters['item_ids'] !== []) {
                $query->whereIn('item_id', $filters['item_ids']);
            } elseif ($filters['item_id'] !== null) {
                $query->where('item_id', $filters['item_id']);
            }
        }
        if ($except !== 'location_type' && $filters['location_type'] !== null) {
            if ($filters['location_type'] === 'unassigned') {
                $query->whereNull('location_id')->whereNull('bundle_instance_id');
            } else {
                $query->where('location_type', $filters['location_type']);
            }
        }
        if ($except !== 'has_image' && $filters['has_image'] !== null) {
            $query->whereRaw($filters['has_image'] === 'yes' ? self::IMAGE : 'NOT '.self::IMAGE);
        }

        return $query;
    }

    /** @param Builder<SerialNumber> $query */
    public static function order(Builder $query, string $sort): void
    {
        $sort = DirectorySort::from($sort);
        $query->orderBy($sort->isDate() ? 'created_at' : 'serial_number', $sort->direction())->orderBy('id');
    }
}
