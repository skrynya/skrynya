<?php

namespace App\Services\Catalog;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Items\Item;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Services\Containers\ContainerLink;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class CatalogRelated
{
    public function __construct(private InventoryMedia $media) {}

    /** @return array<array-key,mixed> */
    public function definitions(CatalogKind $kind, PermissionSet $permissions): array
    {
        $items = ['label' => 'catalog.items', 'icon' => 'box', 'kind' => null, 'permission' => PermissionNames::ITEMS_VIEW];
        $attributes = ['label' => 'catalog.custom_attributes', 'icon' => 'sliders-horizontal', 'kind' => null, 'permission' => PermissionNames::CUSTOM_ATTRIBUTES_VIEW];
        $related = match ($kind) {
            CatalogKind::Brands => ['categories' => ['label' => 'catalog.category.title', 'icon' => 'folder', 'kind' => CatalogKind::Categories, 'permission' => PermissionNames::CATEGORIES_VIEW]],
            CatalogKind::Categories => [
                'children' => ['label' => 'catalog.children', 'icon' => 'folder-tree', 'kind' => CatalogKind::Categories, 'permission' => PermissionNames::CATEGORIES_VIEW],
                'brands' => ['label' => 'catalog.brand.title', 'icon' => 'award', 'kind' => CatalogKind::Brands, 'permission' => PermissionNames::BRANDS_VIEW],
                'customAttributes' => $attributes,
            ],
            CatalogKind::Tags, CatalogKind::ItemTypes => ['customAttributes' => $attributes],
            CatalogKind::ContainerTypes, CatalogKind::EquipmentTypes => [],
        };

        return array_filter([...$related, $kind->usageRelation() => match ($kind) {
            CatalogKind::ContainerTypes => ['label' => 'catalog.containers', 'icon' => 'box', 'kind' => null, 'permission' => PermissionNames::CONTAINERS_VIEW],
            CatalogKind::EquipmentTypes => ['label' => 'catalog.equipments', 'icon' => 'archive', 'kind' => null, 'permission' => PermissionNames::EQUIPMENTS_VIEW],
            default => $items,
        }], fn ($section) => $permissions->allows($section['permission']));
    }

    /** @return array<array-key,mixed> */
    public function sections(Request $request, CatalogKind $kind, Model $row, PermissionSet $permissions, Organization $org): array
    {
        $definitions = $this->definitions($kind, $permissions);
        $active = $request->query('section', array_key_first($definitions));
        abort_unless($active === null || is_string($active) && isset($definitions[$active]), 404);
        $entries = [];
        foreach ($definitions as $key => $definition) {
            $entries[] = ['key' => $key, 'label' => __($definition['label']), 'icon' => $definition['icon'], 'count' => (int) $row->getAttribute(Str::snake($key).'_count'),
                'href' => route($kind->value.'.show', ['organization' => $org->id, 'record' => $row->getKey(), 'section' => $key], absolute: false),
                'emptyLabel' => __('catalog.no_related'), 'action' => null];
        }
        $sections = [];
        if ($active !== null) {
            $definition = $definitions[$active];
            $relation = $row->{$active}();
            $model = $relation->getRelated();
            $page = $relation->where($model->qualifyColumn('organization_id'), $org->id)->orderBy($model->qualifyColumn($model instanceof Container || $model instanceof Equipment ? 'friendly_name' : 'name'))->orderBy($model->qualifyColumn('id'))->paginate(12, [$model->qualifyColumn('*')], 'related_page')->withQueryString();
            $sections[$active] = $page->through(function ($record) use ($definition, $org): array {
                $kind = $definition['kind'];

                return ['id' => $record->id, 'name' => $record instanceof Container || $record instanceof Equipment ? $record->translated_friendly_name : $record->translated_name, 'icon' => $record->getAttribute('icon') ?? $definition['icon'],
                    'color' => $kind?->hasColor() ? $record->color : null,
                    'colorMode' => $kind?->avatarColorMode() ?? 'fill',
                    'image' => $record instanceof Model && $record instanceof InventoryMediaOwner ? $this->media->url($record, 'image') : null,
                    'href' => $record instanceof Container ? ContainerLink::href($record) : ($record instanceof Equipment ? route('equipments.show', ['organization' => $org->id, 'equipment' => $record->id], absolute: false) : ($record instanceof Item ? route('items.show', ['organization' => $org->id, 'item' => $record->id], absolute: false) : ($kind ? route($kind->value.'.show', ['organization' => $org->id, 'record' => $record->id], absolute: false) : null)))];
            });
        }

        return ['sectionNavigation' => $entries, 'activeSection' => $active, 'sections' => (object) $sections];
    }
}
