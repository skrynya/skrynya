<?php

use App\Models\Items\Category;
use App\Models\Items\Item;
use App\Models\Items\ItemType;
use App\Models\Items\SerialNumber;
use App\Models\Items\Tag;
use App\Models\Location\Location;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentType;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use Illuminate\Support\Facades\Storage;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;

function bulkOwner(): array
{
    $names = ['items.view', 'items.edit', 'items.delete', 'categories.view', 'tags.view', 'containers.view', 'containers.create', 'containers.edit', 'containers.delete', 'equipments.view', 'equipments.edit', 'equipments.delete', 'equipment_types.view', 'locations.view', 'serial_numbers.view', 'serial_numbers.edit', 'serial_numbers.delete'];
    foreach ($names as $name) {
        OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Bulk operations']);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $names)->pluck('id'));

    return [$user, $org];
}

it('bulk edits item categories without changing identity or stock and rejects foreign selections and unsupported fields', function () {
    [$user, $org] = bulkOwner();
    [, $foreign] = bulkOwner();
    $item = fn ($organization, $name) => Item::forceCreate(['organization_id' => $organization->id, 'name' => $name, 'total_quantity' => 2]);
    $first = $item($org, 'One');
    $second = $item($org, 'Two');
    $other = $item($foreign, 'Other');
    $category = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Tools', 'icon' => 'folder']);
    $path = '/items/'.$org->id.'/bulk';
    $draft = '/containers/'.$org->id.'/draft/select';
    $this->actingAs($user)->post($draft, ['item_ids' => [$first->id, $second->id], 'selected' => true])->assertSessionHasNoErrors();
    $key = 'container_drafts.'.$user->id.'.'.$org->id;
    $this->patch($path, ['ids' => [$first->id, $second->id], 'changes' => ['category_ids' => [$category->id]]])->assertSessionHasNoErrors()->assertSessionHas($key, [$first->id, $second->id]);
    expect($first->categories()->pluck('categories.id')->all())->toBe([$category->id])->and($second->categories()->pluck('categories.id')->all())->toBe([$category->id])->and($first->fresh()->total_quantity)->toBe('2.0000');
    $this->patchJson($path, ['ids' => [$first->id, $other->id], 'changes' => ['category_ids' => []]])->assertNotFound();
    $this->patchJson($path, ['ids' => [$first->id], 'changes' => ['total_quantity' => 0]])->assertUnprocessable();
    $this->deleteJson($path, ['ids' => [$first->id, $first->id]])->assertUnprocessable();
    expect($first->categories()->count())->toBe(1);
    $tag = Tag::forceCreate(['organization_id' => $org->id, 'name' => 'Old']);
    $new = Tag::forceCreate(['organization_id' => $org->id, 'name' => 'New']);
    $first->tags()->attach($tag->id, ['organization_id' => $org->id]);
    $this->patch($path, ['ids' => [$first->id, $second->id], 'changes' => ['tag_ids' => [$new->id], 'tags_mode' => 'append']])->assertSessionHasNoErrors();
    expect($first->tags()->count())->toBe(2)->and($second->tags()->count())->toBe(1);
    $this->patch($path, ['ids' => [$first->id], 'changes' => ['tag_ids' => [], 'tags_mode' => 'replace']])->assertSessionHasNoErrors();
    expect($first->tags()->count())->toBe(0);
    $this->patchJson($path, ['ids' => [$first->id], 'changes' => ['tags_mode' => 'append']])->assertUnprocessable();
    $role = $org->roles()->firstOrFail();
    $delete = OrganizationPermission::where('name', 'items.delete')->value('id');
    $role->permissions()->detach($delete);
    $this->deleteJson($path, ['ids' => [$first->id]])->assertForbidden();
    $role->permissions()->attach($delete);
    $this->delete($path, ['ids' => [$first->id, $second->id]])->assertSessionHasNoErrors()->assertSessionHas($key, []);
    expect($first->fresh())->toBeNull()->and($second->fresh())->toBeNull();
});

it('rolls back all container deletions and preserves media if a later selected record is in use', function () {
    Storage::fake('local');
    [$user, $org] = bulkOwner();
    $a = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Free', 'code' => 'FREE']);
    $b = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Busy', 'code' => 'BUSY']);
    $child = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Child', 'code' => 'CHILD', 'parent_container_id' => $b->id]);
    $image = 'inventory/containers/'.$org->id.'/'.$a->id.'/00000000-0000-0000-0000-000000000001.webp';
    $a->forceFill(['image' => $image])->save();
    Storage::disk('local')->put($image, 'image');
    $path = '/containers/'.$org->id.'/bulk';
    $this->actingAs($user)->patch($path, ['ids' => [$a->id, $b->id], 'changes' => ['is_active' => false]])->assertSessionHasNoErrors();
    expect($a->fresh()->is_active)->toBeFalse()->and($b->fresh()->is_active)->toBeFalse();
    $this->deleteJson($path, ['ids' => [$a->id, $b->id]])->assertUnprocessable();
    expect($a->fresh())->not->toBeNull()->and($b->fresh())->not->toBeNull();
    Storage::disk('local')->assertExists($image);
    $this->delete($path, ['ids' => [$a->id, $child->id]])->assertSessionHasNoErrors();
    expect($a->fresh())->toBeNull()->and($child->fresh())->toBeNull();
    Storage::disk('local')->assertMissing($image);
});

it('bulk edits and deletes empty equipment using the mobile API', function () {
    [$user, $org] = bulkOwner();
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Storage', 'code' => 'storage', 'icon' => 'house', 'type' => 'internal']);
    $type = EquipmentType::forceCreate(['organization_id' => $org->id, 'name' => 'Cabinet', 'code' => 'cabinet', 'icon' => 'archive', 'color' => '#334455']);
    $rows = collect(['A', 'B'])->map(fn ($name) => Equipment::forceCreate(['organization_id' => $org->id, 'friendly_name' => $name, 'code' => $name, 'type' => 'cabinet', 'equipment_type_id' => $type->id, 'parent_type' => 'location', 'parent_id' => $location->id]));
    $path = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/equipments/bulk';
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $ids = $rows->pluck('id')->all();
    $this->patchJson($path, ['ids' => $ids, 'changes' => ['order_type' => 'bottom_to_top']])->assertNoContent();
    expect($rows[0]->fresh()->order_type->value)->toBe('bottom_to_top')->and($rows[1]->fresh()->friendly_name)->toBe('B');
    $this->deleteJson($path, ['ids' => $ids])->assertNoContent();
    expect(Equipment::whereKey($ids)->exists())->toBeFalse();
});

it('updates serial statuses atomically and removes only available numbers with accurate stock', function () {
    [$user, $org] = bulkOwner();
    $type = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Serialized', 'code' => 'serialized', 'extra' => ['requires_serial_number' => true]]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'item_type_id' => $type->id, 'name' => 'Camera', 'total_quantity' => 2]);
    $box = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Box', 'code' => 'BOX']);
    $a = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $item->id, 'serial_number' => 'ONE']);
    $b = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $item->id, 'serial_number' => 'TWO', 'status' => 'attached', 'location_type' => 'container', 'location_id' => $box->id]);
    $path = '/serial-numbers/'.$org->id.'/bulk';
    $this->actingAs($user)->patchJson($path, ['ids' => [$a->id, $b->id], 'changes' => ['status' => 'retired']])->assertUnprocessable();
    expect($a->fresh()->status->value)->toBe('available');
    $this->patch($path, ['ids' => [$a->id], 'changes' => ['status' => 'maintenance']])->assertSessionHasNoErrors();
    expect($a->fresh()->status->value)->toBe('maintenance');
    $this->deleteJson($path, ['ids' => [$a->id]])->assertUnprocessable();
    $this->patch($path, ['ids' => [$a->id], 'changes' => ['status' => 'available']])->assertSessionHasNoErrors();
    $this->delete($path, ['ids' => [$a->id]])->assertSessionHasNoErrors();
    expect($item->fresh()->total_quantity)->toBe('1.0000')->and($b->fresh()->status->value)->toBe('attached');
});

it('transfers free serials to another serialized item and adjusts both quantities atomically', function () {
    [$user, $org] = bulkOwner();
    $type = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Serialized', 'code' => 'serialized', 'extra' => ['requires_serial_number' => true]]);
    $source = Item::forceCreate(['organization_id' => $org->id, 'item_type_id' => $type->id, 'name' => 'Source', 'total_quantity' => 2]);
    $target = Item::forceCreate(['organization_id' => $org->id, 'item_type_id' => $type->id, 'name' => 'Target', 'total_quantity' => 0]);
    $a = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $source->id, 'serial_number' => 'ONE']);
    $b = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $source->id, 'serial_number' => 'TWO', 'extra' => ['note' => 'keep']]);
    $path = '/serial-numbers/'.$org->id.'/bulk';
    $this->actingAs($user)->patch($path, ['ids' => [$a->id, $b->id], 'changes' => ['item_id' => $target->id, 'status' => 'maintenance']])->assertSessionHasNoErrors();
    expect($source->fresh()->total_quantity)->toBe('0.0000')->and($target->fresh()->total_quantity)->toBe('2.0000')
        ->and($a->fresh()->item_id)->toBe($target->id)->and($b->fresh()->item_id)->toBe($target->id)
        ->and($b->fresh()->getExtraKey('note'))->toBe('keep')->and($b->fresh()->status->value)->toBe('maintenance');
});
