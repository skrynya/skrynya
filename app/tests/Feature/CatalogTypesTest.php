<?php

use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Models\Items\ItemType;
use App\Models\Storage\ContainerType;
use App\Models\Storage\EquipmentType;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Support\ApiContractShape;

function typeCatalogOwner(): array
{
    $names = ['items.view', 'containers.view', 'equipments.view', 'custom_attributes.view', 'custom_attributes.edit'];
    foreach (['item_types', 'container_types', 'equipment_types'] as $domain) {
        foreach (['view', 'create', 'edit', 'delete'] as $action) {
            $names[] = $domain.'.'.$action;
        }
    }
    foreach ($names as $name) {
        OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Types']);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $names)->pluck('id'));

    return [$user, $org];
}

it('supports scoped web and mobile CRUD for all three type catalogs', function (string $path, string $model) {
    [$user, $org] = typeCatalogOwner();
    [, $foreign] = typeCatalogOwner();
    $this->actingAs($user);
    $this->post('/'.$path.'/'.$org->id, [
        'name' => 'Test type', 'code' => 'test-type', 'description' => 'Description', 'color' => '#2563eb',
        'is_active' => false, 'translations' => ['uk' => ['name' => 'Тип', 'description' => 'Опис']],
    ])->assertSessionHasNoErrors();
    $row = $model::query()->sole();
    expect($row->is_active)->toBeFalse()->and($row->getTranslation('description', 'uk'))->toBe('Опис');
    $this->get('/'.$path.'/'.$org->id.'?status=inactive&search=test-type')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('catalog/Index')->where('records.total', 1)->where('records.data.0.code', 'test-type'));
    $this->get('/'.$path.'/'.$org->id.'?color_family=blue')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('records.total', 1)->where('filters.color_family', 'blue'));
    $this->get('/'.$path.'/'.$org->id.'?color_family=red')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('records.total', 0));
    $this->get('/'.$path.'/'.$org->id.'/'.$row->id)->assertOk()->assertInertia(fn (Assert $page) => $page->component('catalog/Show')->where('record.id', $row->id));
    $this->get('/'.$path.'/'.$foreign->id)->assertNotFound();
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/'.$path;
    $contract = '/organizations/{organization}/'.$path;
    ApiContractShape::assert($this->getJson($base.'?color_family=blue')->assertOk()->assertJsonPath('pagination.total', 1), $contract);
    ApiContractShape::assert($this->getJson($base.'/'.$row->id)->assertOk(), $contract.'/{record}');
    $this->patchJson($base.'/'.$row->id, ['is_active' => true])->assertOk()->assertJsonPath('data.is_active', true);
    $this->postJson($base, ['name' => 'Duplicate', 'code' => 'test-type'])->assertUnprocessable()->assertJsonValidationErrors('code');
    $response = $this->postJson($base, ['name' => 'Second', 'code' => 'second'])->assertCreated();
    $this->deleteJson($base.'/'.$response->json('data.id'))->assertNoContent();
    $this->deleteJson($base.'/'.$row->id)->assertNoContent();
})->with([
    ['item-types', ItemType::class],
    ['container-types', ContainerType::class],
    ['equipment-types', EquipmentType::class],
]);

it('maintains item type attribute scopes and protects inventory behavior', function () {
    [$user, $org] = typeCatalogOwner();
    $attribute = CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Material', 'code' => 'material', 'type' => 'text', 'icon' => 'tag']);
    $this->actingAs($user);
    $base = '/item-types/'.$org->id;
    $this->postJson($base, ['name' => 'Ordinary', 'code' => 'ordinary', 'custom_attribute_ids' => [$attribute->id]])->assertRedirect();
    $row = ItemType::query()->sole();
    expect($attribute->fresh()->item_types)->toBe(['ordinary']);
    $this->patchJson($base.'/'.$row->id, ['code' => 'ordinary-new'])->assertRedirect();
    expect($attribute->fresh()->item_types)->toBe(['ordinary-new']);
    $this->deleteJson($base.'/'.$row->id)->assertUnprocessable();
    $this->patchJson($base.'/'.$row->id, ['custom_attribute_ids' => []])->assertRedirect();
    expect($attribute->fresh()->item_types)->toBeNull();
    Item::forceCreate(['organization_id' => $org->id, 'item_type_id' => $row->id, 'name' => 'Test item', 'total_quantity' => 1]);
    $this->patchJson($base.'/'.$row->id, ['requires_serial_number' => true])->assertUnprocessable()->assertJsonValidationErrors('requires_serial_number');
    $this->deleteJson($base.'/'.$row->id)->assertUnprocessable();
});
