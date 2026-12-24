<?php

use App\Enums\Items\SerialNumberStatus;
use App\Models\Items\Item;
use App\Models\Items\ItemType;
use App\Models\Items\SerialNumber;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentSection;
use App\Models\Storage\Shelf;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Gtin\Gtin;
use Skrynya\Laravel\Measurements\Dimension;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Shortflake;

it('stores items and serials using shared GTIN, measurements, JSON Extra and inventory pivots', function (): void {
    $org = Organization::factory()->create();
    $type = (new ItemType(['name' => 'Serialized', 'code' => 'serialized']))->forceFill(['organization_id' => $org->id]);
    $type->requires_serial_number = true;
    $type->save();
    $item = (new Item(['name' => 'Controller', 'item_type_id' => $type->id, 'ean' => '012345678905']))->forceFill(['organization_id' => $org->id]);
    $item->dimension = new Dimension('12', '8', '3');
    $item->save();
    $serial = (new SerialNumber(['serial_number' => 'S-1', 'item_id' => $item->id]))->forceFill(['organization_id' => $org->id]);
    $serial->dimension = ['width' => '13', 'unit' => 'cm'];
    $serial->save();
    $location = app(Shortflake::class)->next();
    DB::table('locations')->insert(['id' => $location, 'organization_id' => $org->id, 'name' => 'Home', 'code' => 'home', 'type' => 'internal', 'icon' => 'home']);
    $equipment = (new Equipment(['code' => 'CAB', 'type' => 'cabinet', 'friendly_name' => 'Cabinet', 'parent_type' => 'location', 'parent_id' => $location]))->forceFill(['organization_id' => $org->id]);
    $equipment->save();
    $section = (new EquipmentSection(['equipment_id' => $equipment->id, 'section' => 'left']))->forceFill(['organization_id' => $org->id]);
    $section->save();
    $shelf = (new Shelf(['equipment_section_id' => $section->id, 'dimension' => ['width' => 20, 'unit' => 'cm']]))->forceFill(['organization_id' => $org->id]);
    $shelf->save();
    $shelf->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => '1.0000', 'serial_number_id' => $serial->id]);
    app()->setLocale('uk');
    $item->refresh();
    $serial->refresh();
    expect($type->items()->sole()->is($item))->toBeTrue()
        ->and($item->ean)->toBeInstanceOf(Gtin::class)
        ->and((string) $item->ean)->toBe('012345678905')
        ->and($item->dimension)->toBeInstanceOf(Dimension::class)
        ->and($item->dimension->width)->toBe('12')
        ->and($serial->dimension->width)->toBe('13')
        ->and($serial->item->is($item))->toBeTrue()
        ->and($serial->status)->toBe(SerialNumberStatus::AVAILABLE)
        ->and($item->availableSerialNumbers()->sole()->is($serial))->toBeTrue()
        ->and($shelf->equipmentSection->is($section))->toBeTrue()
        ->and($section->shelfs()->sole()->is($shelf))->toBeTrue()
        ->and($shelf->translated_name)->toBe('Ліва секція №1')
        ->and($shelf->dimension->width)->toBe('20');
    $linked = $item->storageShelfs()->sole();
    expect($linked->is($shelf))->toBeTrue()
        ->and($linked->pivot->id)->toBeGreaterThan(0)->toBeLessThanOrEqual(9007199254740991)
        ->and($linked->pivot->serial_number_id)->toBe($serial->id);
});

it('rejects serial numbers and item types referencing another organization', function (): void {
    $one = Organization::factory()->create();
    $two = Organization::factory()->create();
    $type = (new ItemType(['name' => 'Standard', 'code' => 'common']))->forceFill(['organization_id' => $one->id]);
    $type->save();
    $item = (new Item(['name' => 'Item', 'item_type_id' => $type->id]))->forceFill(['organization_id' => $one->id]);
    $item->save();
    expect(fn () => DB::transaction(fn () => (new Item(['name' => 'Other', 'item_type_id' => $type->id]))->forceFill(['organization_id' => $two->id])->save()))->toThrow(QueryException::class);
    expect(fn () => DB::transaction(fn () => (new SerialNumber(['serial_number' => 'INVALID', 'item_id' => $item->id]))->forceFill(['organization_id' => $two->id])->save()))->toThrow(QueryException::class);
    expect(Item::forOrganization($two)->count())->toBe(0)->and(SerialNumber::forOrganization($two)->count())->toBe(0);
});
