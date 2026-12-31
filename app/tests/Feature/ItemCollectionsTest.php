<?php

use App\Models\Items\Item;
use App\Models\Items\ItemCollection;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\ApiResources\AttributeResource;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Support\ApiContractShape;

function collectionWorkspace(array $grants): array
{
    $ids = collect($grants)->map(fn ($name) => OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web'])->id);
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Collections test']);
    $org->roles()->firstOrFail()->permissions()->sync($ids);

    return [$user, $org];
}

it('creates collection cards and handles search, filtering, adding, order and deletion without deleting stock', function () {
    [$user,$org] = collectionWorkspace(['collections.view', 'collections.create', 'collections.edit', 'collections.delete', 'items.view']);
    [, $foreign] = collectionWorkspace(['collections.view']);
    $one = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Game One', 'total_quantity' => 2]);
    $two = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Game Two', 'total_quantity' => 3]);
    $outside = Item::forceCreate(['organization_id' => $foreign->id, 'name' => 'Game outside']);
    $base = '/item-collections/'.$org->id;
    $this->actingAs($user)->post($base, ['name' => 'Games', 'code' => 'games', 'description' => 'Favourite games', 'color' => '#334455'])->assertSessionHasNoErrors();
    $collection = ItemCollection::forOrganization($org)->sole();
    $url = $base.'/'.$collection->id;
    $this->get($base.'?search=games&status=active')->assertInertia(fn (Assert $p) => $p->component('item-collections/Index')->where('records.total', 1)->where('records.data.0.itemsCount', 0));
    $this->getJson($url.'/choices?search=Game')->assertOk()->assertJsonCount(2, 'data')->assertJsonMissing(['id' => $outside->id]);
    $this->postJson($url.'/items', ['item_ids' => [$one->id, $outside->id]])->assertUnprocessable();
    expect($collection->items()->count())->toBe(0);
    $this->post($url.'/items', ['item_ids' => [$one->id, $two->id]])->assertSessionHasNoErrors();
    $this->post($url.'/items', ['item_ids' => [$one->id]])->assertSessionHasNoErrors();
    expect($collection->items()->pluck('items.id')->all())->toBe([$one->id, $two->id]);
    $this->get($url)->assertInertia(fn (Assert $p) => $p->component('item-collections/Show')->where('items.total', 2)->where('items.data.0.id', $one->id));
    $this->getJson($url.'/choices')->assertOk()->assertJsonCount(0, 'data');
    $this->patch($url.'/items/'.$two->id, ['direction' => 'up'])->assertSessionHasNoErrors();
    expect($collection->items()->pluck('items.id')->all())->toBe([$two->id, $one->id]);
    $this->delete($url.'/items/'.$one->id)->assertRedirect();
    expect($collection->items()->count())->toBe(1);
    $this->patch($url, ['description' => 'Changed'])->assertSessionHasNoErrors();
    expect($collection->fresh()->name)->toBe('Games');
    $this->delete($url)->assertRedirect();
    expect(ItemCollection::forOrganization($org)->count())->toBe(0)->and($two->fresh()->total_quantity)->toEqual(3)->and($one->fresh()->total_quantity)->toEqual(2);
});

it('keeps hidden items and foreign collections inaccessible to unauthorized viewers', function () {
    [$user,$org] = collectionWorkspace(['collections.view', 'collections.edit']);
    [$other,$foreign] = collectionWorkspace(['collections.view']);
    $record = ItemCollection::forceCreate(['organization_id' => $org->id, 'name' => 'Private']);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Hidden item']);
    $record->items()->attach($item->id, ['organization_id' => $org->id, 'position' => 1]);
    $url = '/item-collections/'.$org->id.'/'.$record->id;
    $this->actingAs($user)->get($url)->assertInertia(fn (Assert $p) => $p->where('items', null)->where('record.itemsCount', null));
    $this->getJson($url.'/choices')->assertForbidden();
    $this->postJson($url.'/items', ['item_ids' => [$item->id]])->assertForbidden();
    $this->delete($url.'/items/'.$item->id)->assertForbidden();
    $this->get('/item-collections/'.$org->id.'?has_items=1')->assertForbidden();
    $this->actingAs($other)->get($url)->assertNotFound();
});

it('serves collection API and private images, documents operations and supports global search', function () {
    Storage::fake('local');
    [$user,$org] = collectionWorkspace(['collections.view', 'collections.create', 'collections.edit', 'collections.delete', 'items.view']);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Book']);
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/item-collections';
    $contract = '/organizations/{organization}/item-collections';
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $bitmap = imagecreatetruecolor(4, 4);
    ob_start();
    imagepng($bitmap);
    $data = 'data:image/png;base64,'.base64_encode(ob_get_clean());
    $response = $this->postJson($base, ['name' => 'Book collection', 'image' => $data])->assertCreated();
    ApiContractShape::assert($response, $contract, 'post');
    $id = $response->json('data.id');
    ApiContractShape::assert($this->getJson($base)->assertOk(), $contract);
    ApiContractShape::assert($this->getJson($base.'/'.$id)->assertOk(), $contract.'/{collection}');
    $this->get($base.'/'.$id.'/media/image')->assertOk()->assertHeader('Content-Type', 'image/webp');
    ApiContractShape::assert($this->getJson($base.'/'.$id.'/choices')->assertOk(), $contract.'/{collection}/choices');
    $this->postJson($base.'/'.$id.'/items', ['item_ids' => [$item->id]])->assertNoContent();
    ApiContractShape::assert($this->getJson($base.'/'.$id.'/items')->assertOk(), $contract.'/{collection}/items');
    ApiContractShape::assert($this->patchJson($base.'/'.$id, ['name' => 'Books'])->assertOk(), $contract.'/{collection}', 'patch');
    $this->getJson('http://api.skrynya.test/api/v1/organizations/'.$org->id.'/search?q=books&type=collections')->assertOk()->assertJsonPath('data.0.results.0.id', $id);
    $this->deleteJson($base.'/'.$id.'/items/'.$item->id)->assertNoContent();
    $this->deleteJson($base.'/'.$id)->assertNoContent();
    expect($item->fresh())->not->toBeNull();
});

it('only accepts collection sorting options from the shared enum', function () {
    [$user, $org] = collectionWorkspace(['collections.view']);
    $a = ItemCollection::forceCreate(['organization_id' => $org->id, 'name' => 'Alpha', 'created_at' => now()->subDay()]);
    $z = ItemCollection::forceCreate(['organization_id' => $org->id, 'name' => 'Zulu', 'created_at' => now()]);
    $base = '/item-collections/'.$org->id;
    $this->actingAs($user);
    foreach (['name-asc' => $a->id, 'name-desc' => $z->id, 'oldest' => $a->id, 'newest' => $z->id] as $sort => $first) {
        $this->get($base.'?sort='.$sort)->assertOk()->assertInertia(fn (Assert $p) => $p->where('filters.sort', $sort)->where('sorts', ['newest', 'oldest', 'name-asc', 'name-desc'])->where('records.data.0.id', $first));
    }
    $this->getJson($base.'?sort=quantity-asc')->assertUnprocessable()->assertJsonValidationErrors('sort');
    $this->getJson($base.'?sort=unknown')->assertUnprocessable()->assertJsonValidationErrors('sort');
    $this->getJson($base.'?sort[]=name-asc')->assertUnprocessable()->assertJsonValidationErrors('sort');
    app('auth')->forgetGuards();
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $api = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/item-collections';
    $this->getJson($api.'?sort=name-desc')->assertOk()->assertJsonPath('data.0.id', $z->id);
    $this->getJson($api.'?sort=quantity-asc')->assertUnprocessable()->assertJsonValidationErrors('sort');
});

it('projects only explicitly declared API fields and keeps counts permission scoped', function () {
    [$user, $org] = collectionWorkspace(['collections.view', 'items.view']);
    $collection = ItemCollection::forceCreate(['organization_id' => $org->id, 'name' => 'Books', 'description' => 'Details', 'extra' => ['private' => 'hidden']]);
    $url = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/item-collections';
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);

    $compact = $this->getJson($url)->assertOk()->assertJsonPath('data.0.items_count', 0)->json('data.0');
    expect(array_keys($compact))->toBe(['id', 'name', 'code', 'icon', 'color', 'image', 'is_active', 'items_count']);
    $detail = $this->getJson($url.'/'.$collection->id)->assertOk()->assertJsonPath('data.description', 'Details')->json('data');
    expect(array_keys($detail))->toBe([...array_keys($compact), 'description', 'image_header', 'base_name', 'translations']);

    $org->roles()->firstOrFail()->permissions()->detach(OrganizationPermission::where('name', 'items.view')->firstOrFail()->id);
    $this->getJson($url)->assertOk()->assertJsonMissingPath('data.0.items_count');
    $this->getJson($url.'/'.$collection->id)->assertOk()->assertJsonMissingPath('data.items_count');
    expect($collection->toResource())->toBeInstanceOf(AttributeResource::class);
    expect($collection->toResource()->resolve())->not->toHaveKeys(['items_count', 'organization_id', 'extra', 'description', 'translations']);
});
