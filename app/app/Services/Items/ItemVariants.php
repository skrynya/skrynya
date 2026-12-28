<?php

namespace App\Services\Items;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Items\CustomAttributeType as Type;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Models\Items\ItemType;
use App\Models\Items\ItemVariantGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class ItemVariants
{
    private const AXIS_SCOPES = ['categories:id', 'tags:id', 'applicableItemTypes:id'];

    private const AXIS_TYPES = [Type::TEXT, Type::NUMBER, Type::BOOLEAN, Type::SELECT, Type::DATE, Type::COLOR, Type::COUNTRY, Type::CURRENCY];

    public function __construct(private ItemAttributeValues $attributes) {}

    /** @return array<int, array<string,mixed>> */
    public function groups(Organization $org): array
    {
        return ItemVariantGroup::query()->forOrganization($org)->with('axes:id')->orderBy('name')->orderBy('id')
            ->get(['id', 'name'])->map(fn (ItemVariantGroup $group) => ['id' => $group->id, 'name' => $group->name, 'axis_ids' => $this->modelIds($group->axes)])->all();
    }

    /** @return array<int, array<string,mixed>> */
    public function axes(Organization $org): array
    {
        return $this->eligibleAxes($org)->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'code', 'type', 'translations'])->map($this->axis(...))->all();
    }

    /** @return array<string,mixed>|null */
    public function detail(Organization $org, Item $item): ?array
    {
        abort_unless($item->organization_id === $org->id, 404);
        if ($item->variant_group_id === null) {
            return null;
        }
        $group = ItemVariantGroup::query()->forOrganization($org)->with('axes:id,name,code,type,translations')->findOrFail($item->variant_group_id);
        $keys = array_fill_keys($group->axes->pluck('code')->all(), true);
        $variants = $group->variants()->forOrganization($org)->orderByTranslation('name')->orderBy('id')->get(['id', 'name', 'translations', 'extra']);

        return ['id' => $group->id, 'name' => $group->name, 'axis_ids' => $this->modelIds($group->axes), 'axes' => $group->axes->map($this->axis(...))->all(),
            'variants' => $variants->map(fn (Item $variant) => ['id' => $variant->id, 'name' => $variant->translated_name, 'values' => array_intersect_key($variant->getExtraArray(), $keys)])->all()];
    }

    /** @param array<string,mixed> $input
     * @return array{group: array<string,mixed>|null}
     */
    public function save(Organization $org, PermissionSet $permissions, int $itemId, array $input): array
    {
        abort_unless($permissions->allows(PermissionNames::ITEMS_VIEW, PermissionNames::ITEMS_EDIT, PermissionNames::CUSTOM_ATTRIBUTES_VIEW), 403);
        $detach = array_key_exists('group_id', $input) && $input['group_id'] === null && ! array_key_exists('name', $input) && ! array_key_exists('axis_ids', $input);
        $creating = ! $detach && ($input['group_id'] ?? null) === null;
        if (is_string($input['name'] ?? null)) {
            $input['name'] = trim($input['name']);
        }
        $data = Validator::make($input, [
            'group_id' => ['nullable', new ShortflakeId],
            'name' => [$creating ? 'required' : 'sometimes', 'filled', 'string', 'max:255'],
            'axis_ids' => [$creating ? 'required' : 'sometimes', 'array', 'list', 'min:1', 'max:16'],
            'axis_ids.*' => ['required', new ShortflakeId, 'distinct'],
        ])->validate();

        return DB::transaction(function () use ($org, $itemId, $data, $detach, $creating): array {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $item = Item::query()->forOrganization($org)->lockForUpdate()->findOrFail($itemId);
            if ($detach) {
                $item->variant_group_id = $item->variant_signature = null;
                $item->save();

                return ['group' => null];
            }
            $group = $creating ? (new ItemVariantGroup)->organization()->associate($org)
                : ItemVariantGroup::query()->forOrganization($org)->whereKey($data['group_id'])->lockForUpdate()->firstOrFail();
            if (! $creating && (isset($data['name']) || isset($data['axis_ids'])) && $item->variant_group_id !== $group->id) {
                throw ValidationException::withMessages(['group_id' => __('item.variant_group_edit_forbidden')]);
            }
            if (isset($data['name'])) {
                $group->name = $data['name'];
                $group->save();
            }
            if (isset($data['axis_ids'])) {
                $this->replaceAxes($org, $group, array_values(array_map('intval', $data['axis_ids'])));
            }
            $item->variant_group_id = $group->id;
            $this->syncSignature($item);
            $item->save();

            return ['group' => $this->detail($org, $item)];
        });
    }

    /** Called after writing item attributes, under the same organization lock as family mutations.
     * @param  list<int>|null  $categories
     * @param  list<int>|null  $tags
     */
    public function syncSignature(Item $item, ?array $categories = null, ?array $tags = null, ?ItemType $type = null): void
    {
        if ($item->variant_group_id === null) {
            $item->variant_signature = null;

            return;
        }
        $group = ItemVariantGroup::query()->where('organization_id', $item->organization_id)->findOrFail($item->variant_group_id);
        $axes = $group->axes()->with(self::AXIS_SCOPES)->get();
        if ($categories === null || $tags === null) {
            $item->loadMissing(['categories:id', 'tags:id', 'itemType']);
            $categories ??= $this->modelIds($item->categories);
            $tags ??= $this->modelIds($item->tags);
            $type = $item->itemType;
        }
        if ($item->bundle_mode !== null || $type?->supports_bundle_components) {
            throw ValidationException::withMessages(['group_id' => __('item.invalid_reference')]);
        }
        $signature = $this->signature($item, $axes, $categories, $tags, $type);
        if ($group->variants()->where('organization_id', $item->organization_id)->where('variant_signature', $signature)->when($item->exists, fn ($query) => $query->whereKeyNot($item->id))->exists()) {
            $this->duplicate();
        }
        $item->variant_signature = $signature;
    }

    /** @param list<int> $axisIds */
    private function replaceAxes(Organization $org, ItemVariantGroup $group, array $axisIds): void
    {
        $axes = $this->eligibleAxes($org)->whereKey($axisIds)->with(self::AXIS_SCOPES)->get();
        if ($axes->count() !== count($axisIds)) {
            throw ValidationException::withMessages(['axis_ids' => __('item.variant_invalid_axes')]);
        }
        $oldIds = $group->axes()->pluck('custom_attributes.id')->all();
        if ($oldIds === $axisIds) {
            return;
        }
        // A different set of axis IDs yields a separate signature namespace; a pure reorder never changes it.
        if (array_diff($axisIds, $oldIds) || array_diff($oldIds, $axisIds)) {
            $seen = [];
            $group->variants()->forOrganization($org)->with(['categories:id', 'tags:id', 'itemType'])->lockForUpdate()->chunkById(200,
                function (Collection $items) use ($axes, &$seen): void {
                    foreach ($items as $item) {
                        $signature = $this->signature($item, $axes, $this->modelIds($item->categories), $this->modelIds($item->tags), $item->itemType);
                        if (isset($seen[$signature])) {
                            $this->duplicate();
                        }
                        $seen[$signature] = true;
                        $item->variant_signature = $signature;
                        $item->save();
                    }
                });
        }
        $pivots = [];
        foreach ($axisIds as $position => $id) {
            $pivots[$id] = ['organization_id' => $org->id, 'position' => $position];
        }
        $group->axes()->sync($pivots);
    }

    /** @param Collection<int,CustomAttribute> $axes
     * @param  list<int>  $categories
     * @param  list<int>  $tags
     */
    private function signature(Item $item, Collection $axes, array $categories, array $tags, ?ItemType $type): string
    {
        if ($axes->isEmpty()) {
            throw ValidationException::withMessages(['axis_ids' => __('item.variant_invalid_axes')]);
        }
        $parts = [];
        $extra = $item->getExtraArray();
        foreach ($axes->sortBy('id') as $axis) {
            $value = $extra[$axis->code] ?? null;
            // ItemAttributeValues is authoritative for storage typing. Never use labels/translations as identity.
            $value = match ($axis->type) {
                Type::NUMBER => is_numeric($value) && is_finite((float) $value) ? ((float) $value == 0.0 ? 0.0 : (float) $value) : null,
                Type::BOOLEAN => match ($value) {
                    true, 1, '1' => true, false, 0, '0' => false, default => null
                },
                Type::COLOR => is_string($value) && preg_match('/^#[0-9a-f]{6}$/iD', $value) === 1 ? strtolower($value) : null,
                Type::SELECT => is_string($value) && in_array($value, $axis->options ?? [], true) ? $value : null,
                Type::TEXT, Type::DATE, Type::COUNTRY, Type::CURRENCY => is_string($value) && trim($value) !== '' ? trim($value) : null,
                default => null,
            };
            if (! $axis->is_active || $value === null || ! $this->attributes->applies($axis, $categories, $tags, $type)) {
                throw ValidationException::withMessages(['attributes.'.$axis->code => __('item.variant_missing_axis', ['attribute' => $axis->translated_name])]);
            }
            $parts[] = [$axis->id, $axis->type->value, $value];
        }

        return hash('sha256', json_encode($parts, JSON_THROW_ON_ERROR));
    }

    /** @return Builder<CustomAttribute> */
    private function eligibleAxes(Organization $org): Builder
    {
        return CustomAttribute::query()->forOrganization($org)->itemValues()->whereIn('type', self::AXIS_TYPES);
    }

    /** @return array{id:int,code:string,label:string,type:string} */
    private function axis(CustomAttribute $axis): array
    {
        return ['id' => $axis->id, 'code' => $axis->code, 'label' => $axis->translated_name, 'type' => $axis->type->value];
    }

    /**
     * @template T of \Illuminate\Database\Eloquent\Model
     *
     * @param  Collection<int,T>  $rows
     * @return list<int>
     */
    private function modelIds(Collection $rows): array
    {
        return array_values(array_map('intval', $rows->modelKeys()));
    }

    private function duplicate(): never
    {
        throw ValidationException::withMessages(['axis_ids' => __('item.variant_duplicate')]);
    }
}
