<?php

namespace App\Services\Containers;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Storage\Container;
use App\Services\Inventory\InventoryMedia;
use App\Services\Items\ItemCardData;
use Illuminate\Database\Eloquent\Builder;
use LogicException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Tpetry\PostgresqlEnhanced\Query\Builder as PostgresBuilder;

/** Read-only, paginated placement cards; physical identities and quantities stay per placement. */
final readonly class ContainerContentDirectory
{
    public function __construct(private InventoryMedia $media) {}

    /** @return Builder<Item> */
    private function matching(Organization $org, Container $container, bool $recursive): Builder
    {
        $query = Item::query()->where('items.organization_id', $org->id)
            ->join('item_container', 'item_container.item_id', '=', 'items.id')
            ->where('item_container.organization_id', $org->id);
        if (! $recursive) {
            return $query->where('item_container.container_id', $container->id);
        }

        $root = Container::query()->forOrganization($org)->whereKey($container->id)->select('containers.id');
        $children = Container::query()->forOrganization($org)
            ->join('container_tree', 'container_tree.id', '=', 'containers.parent_container_id')->select('containers.id');
        // UNION over stable IDs handles arbitrary nesting and terminates on malformed legacy cycles.
        $root->union($children->toBase());
        $base = $query->getQuery();
        if (! $base instanceof PostgresBuilder) {
            throw new LogicException('Container hierarchy requires PostgreSQL Enhanced.');
        }
        $base->withExpression('container_tree', $root->toBase(), ['recursive' => true]);

        return $query->whereIn('item_container.container_id', fn ($ids) => $ids->from('container_tree')->select('id'));
    }

    public function count(Organization $org, PermissionSet $permissions, Container $container): int
    {
        abort_unless($permissions->allows(PermissionNames::CONTAINERS_VIEW, PermissionNames::ITEMS_VIEW), 403);

        return $this->matching($org, $container, true)->count();
    }

    /** @return array<string, mixed> */
    public function page(Organization $org, PermissionSet $permissions, Container $container, bool $recursive, int $total): array
    {
        abort_unless($permissions->allows(PermissionNames::CONTAINERS_VIEW, PermissionNames::ITEMS_VIEW), 403);
        $query = $this->matching($org, $container, $recursive)
            ->select(['items.id', 'items.organization_id', 'items.name', 'items.description', 'items.icon', 'items.image', 'items.image_header', 'items.ean', 'items.total_quantity', 'items.bundle_mode', 'items.variant_group_id', 'items.brand_id', 'items.item_type_id', 'items.unit_of_measurement_id', 'items.translations', 'item_container.id as placement_id', 'item_container.container_id as placement_container_id', 'item_container.quantity as placement_quantity', 'item_container.serial_number_id as placement_serial_id', 'item_container.bundle_instance_id as placement_instance_id'])
            ->with('unitOfMeasurement');
        if ($permissions->allows(PermissionNames::BRANDS_VIEW)) {
            $query->with('brand:id,organization_id,name,translations,icon,color,image');
        }
        if ($permissions->allows(PermissionNames::ITEM_TYPES_VIEW)) {
            $query->with('itemType:id,name,translations');
        }
        $page = $query->orderBy('item_container.id')->paginate(24, ['*'], $recursive ? 'all_items_page' : 'items_page', total: $total)
            ->withQueryString()->appends('section', $recursive ? 'all_contents' : 'contents');

        $rows = $page->getCollection();
        $sources = $recursive && $rows->isNotEmpty() ? Container::query()->forOrganization($org)->whereKey($rows->pluck('placement_container_id')->unique()->all())
            ->get(['id', 'organization_id', 'friendly_name', 'translations', 'code', 'container_type'])->keyBy('id') : collect();
        $serialView = $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW);
        $serialIds = $rows->pluck('placement_serial_id')->filter()->unique()->all();
        $serials = $serialView && $serialIds !== [] ? SerialNumber::query()->forOrganization($org)->whereKey($serialIds)
            ->pluck('serial_number', 'id') : collect();

        return $page->through(function (Item $item) use ($permissions, $recursive, $sources, $serialView, $serials): array {
            $serialId = $item->getAttribute('placement_serial_id');
            $instanceId = $item->getAttribute('placement_instance_id');
            $source = $sources->get($item->getAttribute('placement_container_id'));
            $canRemove = ! $recursive && $permissions->allows(PermissionNames::CONTAINERS_EDIT, PermissionNames::ITEMS_EDIT)
                && (($serialId === null && $instanceId === null) || $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT));

            return [
                ...ItemCardData::present($item, $permissions, $this->media),
                'quantity' => (string) $item->getAttribute('placement_quantity'),
                'placementId' => (int) $item->getAttribute('placement_id'),
                'canRemove' => $canRemove,
                ...($serialView ? ['serialNumberId' => $serialId, 'serialNumber' => $serialId !== null ? $serials->get($serialId) : null, 'bundleInstanceId' => $instanceId] : []),
                ...($source instanceof Container ? ['sourceContainer' => [
                    'id' => $source->id, 'name' => $source->translated_friendly_name, 'code' => $source->code,
                    'href' => ContainerLink::href($source),
                ]] : []),
            ];
        })->toArray();
    }
}
