<?php

namespace App\Services\Stickers;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Skrynya\Laravel\DatabaseSearch\SearchPattern;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class StickerEntityReader
{
    public function __construct(private StickerPresenter $presenter, private StickerContentReader $contents, private InventoryMedia $media) {}

    /** @return array<array-key,mixed> */
    public function search(Organization $org, PermissionSet $permissions, ?string $type, string $search, bool $api = false): array
    {
        $images = new StickerMedia($this->media, $api);
        $types = $type === null || $type === 'all' ? StickerTypes::visible($permissions) : [$type];
        $results = [];
        foreach ($types as $kind) {
            abort_unless(StickerTypes::allowed($kind, $permissions), 403);
            $query = $this->query($org, $permissions, $kind);
            if ($search !== '') {
                $this->filter($query, $kind, $search);
            }
            foreach ($query->orderBy('id')->limit(count($types) === 1 ? 50 : 12)->get() as $row) {
                $results[] = $this->presenter->present($row, $kind, $permissions, $images);
            }
        }

        return $results;
    }

    /**
     * @param  array<array-key,mixed>  $selection
     * @return array<array-key,mixed>
     */
    public function resolve(Organization $org, PermissionSet $permissions, array $selection, bool $api = false, ?StickerMedia $images = null): array
    {
        $images ??= new StickerMedia($this->media, $api);
        $resolved = [];
        foreach (collect($selection)->groupBy('type') as $type => $entries) {
            abort_unless(StickerTypes::allowed($type, $permissions), 403);
            $ids = $entries->pluck('id')->unique()->values()->all();
            $rows = $this->query($org, $permissions, $type)->whereKey($ids)->get();
            abort_unless($rows->count() === count($ids), 404);
            $details = $this->contents->read($rows, $type, $org->id, $permissions, $images);
            foreach ($rows as $row) {
                $resolved[$type.':'.$row->getKey()] = $this->presenter->present($row, $type, $permissions, $images, $details[$row->getKey()] ?? []);
            }
        }

        return array_map(fn ($entry) => $resolved[$entry['type'].':'.$entry['id']], $selection);
    }

    /** @return Builder<covariant Model> */
    private function query(Organization $org, PermissionSet $permissions, string $type): Builder
    {
        $model = StickerTypes::MODELS[$type];
        $query = $model::query()->where('organization_id', $org->id);

        return match ($type) {
            'item' => $query->with('unitOfMeasurement'),
            'serial_number' => $query->whereHas('item', fn ($q) => $q->where('organization_id', $org->id))->with('item'),
            'floor' => $query->whereHas('location', fn ($q) => $q->where('organization_id', $org->id))->with('location'),
            'room' => $query->whereHas('floor', fn ($q) => $q->where('organization_id', $org->id))->with('floor'),
            'shelf' => $query->whereHas('equipmentSection', fn ($q) => $q->where('organization_id', $org->id)->whereHas('equipment', fn ($q) => $q->where('organization_id', $org->id)))->with('equipmentSection.equipment'),
            'container' => $query->when($permissions->allows(PermissionNames::CONTAINER_TYPES_VIEW), fn ($q) => $q->with('containerType')),
            default => $query,
        };
    }

    /** @param Builder<covariant Model> $query */
    private function filter(Builder $query, string $type, string $search): void
    {
        if ($type === 'serial_number') {
            $query->where(fn ($q) => $q->where('serial_number', 'ilike', SearchPattern::containsLiteral($search))->orWhereHas('item', fn ($item) => $item->whereSearchLiteral($search)));
        } elseif ($type === 'shelf') {
            $query->where(fn ($q) => $q->whereHas('equipmentSection', fn ($section) => $section->where('friendly_name', 'ilike', SearchPattern::containsLiteral($search))->orWhere('section', 'ilike', SearchPattern::containsLiteral($search))->orWhereHas('equipment', fn ($equipment) => $equipment->whereSearchLiteral($search)))
                ->when(ctype_digit($search), fn ($q) => $q->orWhere('order_position', min(10000, (int) $search))));
        } elseif ($type === 'floor' || $type === 'room') {
            $query->where(fn ($q) => $q->whereSearchLiteral($search)->when(preg_match('/^-?\d{1,6}$/', $search), fn ($q) => $q->orWhere($type.'_number', (int) $search)));
        } else {
            $query->whereSearchLiteral($search);
        }
    }
}
