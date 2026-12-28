<?php

namespace App\Services\Items;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Items\Item;
use App\Models\Items\ItemBundleComponent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;
use Skrynya\Laravel\Shortflake\Shortflake;

final class ItemBundles
{
    public function __construct(private readonly ItemBundleDirectory $directory) {}

    /**
     * The outer item query must use its ordinary "items" table name.
     * PostgreSQL div(numeric, numeric) is exact; unlike round(), incomplete kits never count.
     *
     * @return literal-string
     */
    public static function effectiveQuantitySql(): string
    {
        return <<<'SQL'
        (CASE WHEN items.bundle_mode = 'virtual' THEN COALESCE((
            SELECT min(div(part.total_quantity, recipe.quantity))
            FROM item_bundle_components AS recipe
            JOIN items AS part ON part.id = recipe.component_item_id AND part.organization_id = recipe.organization_id
            WHERE recipe.bundle_item_id = items.id AND recipe.organization_id = items.organization_id
        ), 0) ELSE items.total_quantity END)
        SQL;
    }

    /** @return list<array{id:int,label:string}> */
    public function choices(Organization $org, Item $item, ?string $search = null, ?string $mode = null, bool $allowSerialized = false): array
    {
        return $this->directory->choices($org, $item, $search, $mode, $allowSerialized);
    }

    public static function tracked(Item $bundle): bool
    {
        if ($bundle->bundle_mode !== 'physical') {
            return false;
        }

        return Item::query()->whereKey($bundle->id)->where('organization_id', $bundle->organization_id)
            ->where(fn (Builder $query) => $query->whereHas('bundleComponents.component.itemType', fn (Builder $type) => $type->where('extra->requires_serial_number', true))
                ->orHas('bundleInstances'))->exists();
    }

    /** @return list<array{id:int,label:string}> */
    public function serialChoices(Organization $org, Item $bundle, int $componentId, ?string $search = null): array
    {
        return $this->directory->serialChoices($org, $bundle, $componentId, $search);
    }

    /** @return array{mode:string,components:list<array{item_id:int,name:string,quantity:string,href:string,stock:string,serialized:bool}>,available:int,assemble_limit:int,disassemble_limit:int,tracked:bool,instances:list<array{id:int,placed:bool,serials:list<array{id:int,item_id:int,serial_number:string}>}>,has_more_instances:bool}|null */
    public function detail(Organization $org, Item $item, bool $canViewSerials = false): ?array
    {
        return $this->directory->detail($org, $item, $canViewSerials);
    }

    /** @param array<string,mixed> $input */
    public function save(Organization $org, PermissionSet $permissions, int $bundleId, array $input): void
    {
        abort_unless($permissions->allows(PermissionNames::ITEMS_VIEW, PermissionNames::ITEMS_EDIT), 403);
        $data = Validator::make($input, [
            'mode' => ['sometimes', 'required', 'in:virtual,physical'],
            'components' => ['present', 'array', 'list', 'max:100'],
            'components.*' => ['required', 'array:item_id,quantity'],
            'components.*.item_id' => ['bail', 'required', new ShortflakeId, 'distinct'],
            'components.*.quantity' => ['bail', 'required', 'numeric', 'decimal:0,4', 'between:0.0001,'.ItemBundleInventory::MAX_STOCK],
        ])->validate();
        DB::transaction(function () use ($org, $permissions, $bundleId, $data): void {
            $bundle = ItemBundleInventory::lockedBundle($org, $bundleId);
            $mode = $data['mode'] ?? $bundle->bundle_mode;
            $recipe = [];
            foreach ($data['components'] as $line) {
                $recipe[(int) $line['item_id']] = bcadd(ItemStock::decimal($line['quantity']), '0', 4);
            }
            $existing = ItemBundleInventory::recipe($org, $bundle);
            $unchanged = $mode === $bundle->bundle_mode && $recipe === $existing->pluck('quantity', 'component_item_id')->all();
            if ($unchanged) {
                return;
            }
            if (bccomp($bundle->total_quantity, '0', 4) !== 0 || ItemStock::hasPlacements($bundle) || ItemBundleInventory::personOwned($bundle)) {
                $this->invalid('components', 'bundle_locked_recipe');
            }
            $parts = ItemBundleInventory::parts($org, array_keys($recipe), locks: true, withStock: false);
            $serialCount = 0;
            foreach ($recipe as $id => $quantity) {
                $part = $parts->find($id);
                if ($part === null || $id === $bundleId || $part->bundle_mode !== null || $part->itemType?->supports_bundle_components) {
                    $this->invalid('components', 'bundle_invalid_component');
                }
                ItemBundleInventory::checkQuantity($part, $quantity, physical: $mode === 'physical');
                if ($mode === 'physical' && $part->itemType?->requires_serial_number) {
                    abort_unless($permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT), 403);
                    $serialCount += (int) $quantity;
                }
            }
            if ($serialCount > ItemBundleInstances::MAX_SERIALS) {
                $this->invalid('components', 'bundle_serial_required');
            }
            if ($mode !== $bundle->bundle_mode) {
                $bundle->bundle_mode = $mode;
                $bundle->save();
            }
            $bundle->bundleComponents()->where('organization_id', $org->id)->delete();
            $rows = [];
            $now = now();
            foreach ($recipe as $id => $quantity) {
                $rows[] = ['id' => app(Shortflake::class)->next(), 'organization_id' => $org->id,
                    'bundle_item_id' => $bundleId, 'component_item_id' => $id, 'quantity' => $quantity,
                    'position' => count($rows), 'created_at' => $now, 'updated_at' => $now];
            }
            if ($rows !== []) {
                ItemBundleComponent::query()->insert($rows);
            }
        });
    }

    /** @param array<string,mixed> $input */
    public function assemble(Organization $org, PermissionSet $permissions, int $bundleId, array $input): void
    {
        $this->move($org, $permissions, $bundleId, $input, assembling: true);
    }

    /** @param array<string,mixed> $input */
    public function disassemble(Organization $org, PermissionSet $permissions, int $bundleId, array $input): void
    {
        $this->move($org, $permissions, $bundleId, $input, assembling: false);
    }

    /** @param array<string,mixed> $input */
    private function move(Organization $org, PermissionSet $permissions, int $bundleId, array $input, bool $assembling): void
    {
        abort_unless($permissions->allows(PermissionNames::ITEMS_VIEW, PermissionNames::ITEMS_EDIT), 403);
        $data = Validator::make($input, [
            'quantity' => ['bail', 'required', 'integer', 'regex:/\A[1-9][0-9]{0,7}\z/D'],
            'serial_ids' => ['sometimes', 'array', 'list', 'max:'.ItemBundleInstances::MAX_SERIALS],
            'serial_ids.*' => ['bail', 'required', new ShortflakeId, 'distinct'],
            'instance_id' => ['sometimes', 'required', new ShortflakeId],
        ])->validate();
        $count = (int) $data['quantity'];
        DB::transaction(function () use ($org, $permissions, $bundleId, $count, $assembling, $data): void {
            $bundle = ItemBundleInventory::lockedBundle($org, $bundleId);
            if ($bundle->bundle_mode !== 'physical') {
                $this->invalid('mode', 'bundle_physical_only');
            }
            $recipe = ItemBundleInventory::recipe($org, $bundle);
            if ($recipe->isEmpty()) {
                $this->invalid('components', 'bundle_required_recipe');
            }
            if ((! $assembling && (ItemBundleInventory::personOwned($bundle) || bccomp((string) $count, bcsub($bundle->total_quantity, ItemStock::allocated($bundle), 4), 4) > 0))
                || ($assembling && bccomp(bcadd($bundle->total_quantity, (string) $count, 4), ItemBundleInventory::MAX_STOCK, 4) > 0)) {
                $this->invalid('quantity', 'bundle_stock');
            }
            $parts = ItemBundleInventory::parts($org, ItemBundleInventory::componentIds($recipe), locks: true);
            $required = [];
            foreach ($recipe as $line) {
                $part = $parts->findOrFail($line->component_item_id);
                if ($part->bundle_mode !== null || $part->itemType?->supports_bundle_components) {
                    $this->invalid('components', 'bundle_invalid_component');
                }
                ItemBundleInventory::checkQuantity($part, $line->quantity, physical: true);
                if ($part->itemType?->requires_serial_number) {
                    if (bccomp($part->total_quantity, ItemStock::decimal($part->getAttribute('standalone_serials')), 4) !== 0) {
                        $this->invalid('components', 'bundle_serial_unavailable');
                    }
                    $required[$part->id] = (int) $line->quantity;
                }
                $movement = bcmul((string) $count, $line->quantity, 4);
                if (($assembling && bccomp(ItemBundleInventory::freeStock($part), $movement, 4) < 0)
                    || (! $assembling && bccomp(bcadd($part->total_quantity, $movement, 4), ItemBundleInventory::MAX_STOCK, 4) > 0)) {
                    $this->invalid('quantity', 'bundle_stock');
                }
            }
            $instances = ItemBundleInstances::query($org, $bundle)->count();
            if ($required !== [] || $instances > 0) {
                abort_unless($permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT), 403);
                if ($required === [] || ItemBundleInstances::legacyPlacement($bundle) || $instances !== (int) $bundle->total_quantity) {
                    $this->invalid('quantity', 'bundle_legacy_placement');
                }
                if ($count !== 1) {
                    $this->invalid('quantity', 'bundle_serial_required');
                }
                if ($assembling) {
                    if (array_key_exists('instance_id', $data)) {
                        $this->invalid('instance_id', 'bundle_instance_invalid');
                    }
                    ItemBundleInstances::assemble($org, $bundle, $required, array_values(array_map('intval', $data['serial_ids'] ?? [])));
                } else {
                    if (! isset($data['instance_id']) || ! empty($data['serial_ids'])) {
                        $this->invalid('instance_id', 'bundle_instance_required');
                    }
                    ItemBundleInstances::disassemble($org, $bundle, $required, (int) $data['instance_id']);
                }
            } elseif (! empty($data['serial_ids']) || isset($data['instance_id'])) {
                $this->invalid('quantity', 'bundle_instance_invalid');
            }
            $this->moveComponents($org, $bundleId, $assembling ? -$count : $count);
            $bundle->total_quantity = $assembling ? bcadd($bundle->total_quantity, (string) $count, 4) : bcsub($bundle->total_quantity, (string) $count, 4);
            $bundle->save();
        });
    }

    private function moveComponents(Organization $org, int $bundleId, int $delta): void
    {
        // All parts are locked and validated. UPDATE FROM applies one signed movement per recipe row.
        $movements = ItemBundleComponent::query()->forOrganization($org)->where('bundle_item_id', $bundleId)
            ->select(['component_item_id', 'organization_id'])->selectRaw('quantity * CAST(? AS integer) AS delta', [$delta]);
        $updates = ['total_quantity' => DB::raw('items.total_quantity + movement.delta'), 'updated_at' => now()];
        if (auth()->id() !== null) {
            $updates['updated_by_id'] = auth()->id();
        }
        Item::query()->joinSub($movements, 'movement', function (JoinClause $join): void {
            $join->on('movement.component_item_id', '=', 'items.id')->on('movement.organization_id', '=', 'items.organization_id');
        })->toBase()->updateFrom($updates);
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => __('item.'.$message)]);
    }
}
