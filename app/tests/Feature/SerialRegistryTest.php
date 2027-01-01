<?php

use App\Enums\Items\SerialNumberStatus;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Models\Items\ItemType;
use App\Models\Items\SerialNumber;
use App\Models\Storage\Container;
use App\Models\User;
use App\Services\Backups\BackupMediaPaths;
use App\Services\Organizations\OrganizationWriter;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Support\ApiContractShape;

function serialRegistry(): array
{
    $permissions = ['items.view', 'items.edit', 'serial_numbers.view', 'serial_numbers.create', 'serial_numbers.edit', 'serial_numbers.delete', 'custom_attributes.view', 'containers.view'];
    foreach ($permissions as $permission) {
        OrganizationPermission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Serial registry']);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $permissions)->pluck('id'));
    $type = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Serialized', 'code' => 'serialized', 'extra' => ['requires_serial_number' => true]]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'item_type_id' => $type->id, 'name' => 'Camera', 'total_quantity' => 0]);

    return [$user, $org, $item];
}

it('registers serials with optional scoped metadata, dimensions, private photos and accurate stock', function () {
    Storage::fake('local');
    [$user, $org, $item] = serialRegistry();
    [, $foreign, $foreignItem] = serialRegistry();
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Calibration', 'code' => 'calibration', 'type' => 'number']);
    CustomAttribute::forceCreate(['organization_id' => $foreign->id, 'name' => 'Foreign', 'code' => 'foreign', 'type' => 'text']);
    $this->actingAs($user);
    $base = '/serial-numbers/'.$org->id;
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page->component('serial-numbers/Index')->where('canCreate', true)->where('records.total', 0));
    $image = imagecreatetruecolor(16, 16);
    ob_start();
    imagepng($image);
    $data = 'data:image/png;base64,'.base64_encode(ob_get_clean());
    $this->post($base, ['item_id' => $item->id, 'serial_number' => 'CAM-001', 'status' => 'maintenance', 'image' => $data, 'dimension' => ['unit' => 'cm', 'width' => 8], 'attribute__calibration' => '1.5'])->assertSessionHasNoErrors();
    $serial = SerialNumber::where('organization_id', $org->id)->sole();
    expect($serial->status)->toBe(SerialNumberStatus::MAINTENANCE)->and($item->fresh()->total_quantity)->toBe('1.0000')->and($serial->getExtraArray()['calibration'])->toEqual(1.5);
    Storage::disk('local')->assertExists($serial->image);
    $this->get($base.'/'.$serial->id.'/images/image')->assertOk();
    expect(BackupMediaPaths::fromRow('serial_numbers', $serial->getAttributes()))->toBe([$serial->image]);
    $this->get($base.'?search=Camera&status=maintenance&has_image=yes')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1)->where('records.data.0.serial_number', 'CAM-001'));
    $this->get($base.'/'.$serial->id)->assertOk()->assertInertia(fn (Assert $page) => $page->component('serial-numbers/Show')->where('record.id', $serial->id)->where('initialValues.attribute__calibration', 1.5));
    $this->patchJson($base.'/'.$serial->id, ['attributes' => ['foreign' => 'invalid']])->assertUnprocessable();
    $this->postJson($base, ['item_id' => $foreignItem->id, 'serial_number' => 'FOREIGN'])->assertNotFound();
    $this->patch($base.'/'.$serial->id, ['status' => 'available', 'attribute__calibration' => '2.5'])->assertSessionHasNoErrors();
    expect($serial->fresh()->getExtraArray()['calibration'])->toEqual(2.5);
    $this->delete($base.'/'.$serial->id)->assertRedirect($base);
    Storage::disk('local')->assertMissing($serial->image);
    expect($item->fresh()->total_quantity)->toBe('0.0000');
});

it('protects placement-managed status and organization-scoped media and API fields', function () {
    [$user, $org, $item] = serialRegistry();
    [$other, $foreign, $foreignItem] = serialRegistry();
    $box = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Box', 'code' => 'BOX']);
    $attached = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $item->id, 'serial_number' => 'PLACED', 'status' => 'attached', 'location_type' => 'container', 'location_id' => $box->id]);
    SerialNumber::forceCreate(['organization_id' => $foreign->id, 'item_id' => $foreignItem->id, 'serial_number' => 'FOREIGN']);
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/serial-numbers';
    $contract = '/organizations/{organization}/serial-numbers';
    ApiContractShape::assert($this->getJson($base)->assertOk()->assertJsonPath('pagination.total', 1), $contract);
    ApiContractShape::assert($this->getJson($base.'/'.$attached->id)->assertOk()->assertJsonPath('data.location_id', $box->id), $contract.'/{serial}');
    $this->patchJson($base.'/'.$attached->id, ['status' => 'available'])->assertUnprocessable()->assertJsonValidationErrors('status');
    $this->deleteJson($base.'/'.$attached->id)->assertUnprocessable();
    $this->postJson($base, ['serial_number' => 'FORGED', 'item_id' => $item->id, 'status' => 'bundled'])->assertUnprocessable();
    $created = $this->postJson($base, ['serial_number' => 'NEW', 'item_id' => $item->id])->assertCreated();
    ApiContractShape::assert($created, $contract, 'post');
    $this->patchJson($base.'/'.$created->json('data.id'), ['status' => 'retired'])->assertOk()->assertJsonPath('data.status', 'retired');
    $org->roles()->firstOrFail()->permissions()->detach(OrganizationPermission::whereIn('name', ['containers.view', 'custom_attributes.view'])->pluck('id'));
    $this->getJson($base.'/'.$attached->id)->assertOk()->assertJsonMissingPath('data.location_id')->assertJsonMissingPath('data.attributes');
    $this->getJson($base.'?location_type=container')->assertForbidden();
    $this->getJson(str_replace((string) $org->id, (string) $foreign->id, $base))->assertNotFound();
});
