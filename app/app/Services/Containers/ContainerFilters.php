<?php

namespace App\Services\Containers;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Directories\DirectorySort;
use App\Models\Storage\Container;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final class ContainerFilters
{
    public const array SORTS = [...DirectorySort::DATE_NAME, DirectorySort::CustomOrder];

    private const STATUS = ['active', 'inactive'];

    private const PRESENCE = ['yes', 'no'];

    /** @return array{search:string,sort:string,status:?string,container_type_id:?int,parent_filter:?string,contents_filter:?string,nesting_filter:?string} */
    public function read(Request $request, PermissionSet $permissions): array
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::enum(DirectorySort::class)->only(self::SORTS)],
            'status' => ['nullable', Rule::in(self::STATUS)],
            'container_type_id' => ['nullable', new ShortflakeId],
            'parent_filter' => ['nullable', 'string', 'regex:/\\A(?:unassigned|(?:location|floor|room|equipment|shelf|vehicle|container):[1-9][0-9]{0,15})\\z/D'],
            'contents_filter' => ['nullable', Rule::in(self::PRESENCE)],
            'nesting_filter' => ['nullable', Rule::in(self::PRESENCE)],
        ]);
        abort_if(isset($data['container_type_id']) && ! $permissions->allows(PermissionNames::CONTAINER_TYPES_VIEW), 403);
        abort_if(isset($data['contents_filter']) && ! $permissions->allows(PermissionNames::ITEMS_VIEW), 403);
        if (isset($data['parent_filter']) && $data['parent_filter'] !== 'unassigned') {
            [$type, $id] = explode(':', $data['parent_filter'], 2);
            abort_unless(ContainerParents::canViewType($type, $permissions), 403);
            Validator::make(['parent_filter' => $id], ['parent_filter' => [new ShortflakeId]])->validate();
        }

        return ['search' => trim($data['search'] ?? ''), 'sort' => $data['sort'] ?? DirectorySort::Newest->value, 'status' => $data['status'] ?? null,
            'container_type_id' => isset($data['container_type_id']) ? (int) $data['container_type_id'] : null,
            'parent_filter' => $data['parent_filter'] ?? null, 'contents_filter' => $data['contents_filter'] ?? null, 'nesting_filter' => $data['nesting_filter'] ?? null];
    }

    /** @param Builder<Container> $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Container>
     */
    public function apply(Builder $query, array $filters, ?string $except = null): Builder
    {
        $filters = Arr::except($filters, $except === null ? [] : [$except]);
        $query->when($filters['status'] ?? null, fn ($q, $v) => $q->where('is_active', $v === 'active'))
            ->when($filters['container_type_id'] ?? null, fn ($q, $v) => $q->where('container_type_id', $v))
            ->when($filters['contents_filter'] ?? null, fn ($q, $v) => $v === 'yes' ? $q->has('items') : $q->doesntHave('items'))
            ->when($filters['nesting_filter'] ?? null, fn ($q, $v) => $v === 'yes' ? $q->has('children') : $q->doesntHave('children'));
        $parent = $filters['parent_filter'] ?? null;
        if ($parent === 'unassigned') {
            $query->whereNull(['parent_container_id', 'parent_id']);
        } elseif (is_string($parent)) {
            [$type, $id] = explode(':', $parent, 2);
            if ($type === 'container') {
                $query->where('parent_container_id', $id);
            } else {
                $query->whereNull('parent_container_id')->where('parent_type', $type)->where('parent_id', $id);
            }
        }

        return $query;
    }
}
