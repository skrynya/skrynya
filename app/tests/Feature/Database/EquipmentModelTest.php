<?php

use App\Enums\Storage\StorageUnitOrderType;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentSection;
use App\Models\Storage\EquipmentType;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Measurements\Dimension;
use Skrynya\Laravel\Measurements\Thickness;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Shortflake;

it('stores equipment with ordered sections, typed measurements and localized labels', function (): void {
    $organization = Organization::factory()->create();
    $location = app(Shortflake::class)->next();
    DB::table('locations')->insert(['id' => $location, 'organization_id' => $organization->id, 'name' => 'Home', 'code' => 'home', 'type' => 'internal', 'icon' => 'home']);
    $type = (new EquipmentType(['name' => 'Cabinet', 'code' => 'cabinet']))->forceFill(['organization_id' => $organization->id]);
    $type->save();
    $equipment = new Equipment([
        'code' => 'CAB-1', 'type' => 'cabinet', 'equipment_type_id' => $type->id,
        'friendly_name' => 'Cabinet', 'parent_type' => 'location', 'parent_id' => $location,
        'order_type' => StorageUnitOrderType::BOTTOM_TO_TOP,
        'dimension' => ['width' => 80, 'height' => 170, 'length' => 30, 'unit' => 'cm'],
        'thickness' => ['thickness' => 1.6, 'unit' => 'cm'],
    ]);
    $equipment->forceFill(['organization_id' => $organization->id])->save();
    $section = new EquipmentSection(['equipment_id' => $equipment->id, 'section' => 'left', 'dimension' => ['width' => 30, 'unit' => 'cm'], 'thickness' => ['thickness' => 2, 'unit' => 'cm']]);
    $section->forceFill(['organization_id' => $organization->id])->save();
    $section->refresh();
    $equipment->refresh();
    app()->setLocale('uk');
    expect($equipment->id)->toBeGreaterThan(0)->toBeLessThanOrEqual(9007199254740991)
        ->and($equipment->order_type)->toBe(StorageUnitOrderType::BOTTOM_TO_TOP)
        ->and($equipment->dimension)->toBeInstanceOf(Dimension::class)
        ->and((float) $equipment->dimension->width)->toBe(80.0)
        ->and($equipment->thickness)->toBeInstanceOf(Thickness::class)
        ->and((float) $equipment->thickness->value())->toBe(1.6)
        ->and($equipment->equipmentType->is($type))->toBeTrue()
        ->and($equipment->equipmentSections->modelKeys())->toBe([$section->id])
        ->and($section->equipment->is($equipment))->toBeTrue()
        ->and($section->dimension)->toBeInstanceOf(Dimension::class)
        ->and($section->thickness)->toBeInstanceOf(Thickness::class)
        ->and($section->translated_name)->toBe('Ліва секція')
        ->and($type->equipments()->count())->toBe(1);
    $section->setTranslation('friendly_name', 'uk', 'Моя секція')->save();
    expect($section->fresh()->translated_friendly_name)->toBe('Моя секція');
});

it('rejects equipment and section links across organizations', function (): void {
    $first = Organization::factory()->create();
    $second = Organization::factory()->create();
    $location = app(Shortflake::class)->next();
    $secondLocation = app(Shortflake::class)->next();
    DB::table('locations')->insert([
        ['id' => $location, 'organization_id' => $first->id, 'name' => 'Home', 'code' => 'home', 'type' => 'internal', 'icon' => 'home'],
        ['id' => $secondLocation, 'organization_id' => $second->id, 'name' => 'Home', 'code' => 'home', 'type' => 'internal', 'icon' => 'home'],
    ]);
    $type = (new EquipmentType(['name' => 'Cabinet', 'code' => 'cabinet']))->forceFill(['organization_id' => $first->id]);
    $type->save();
    $values = ['code' => 'CAB', 'type' => 'cabinet', 'friendly_name' => 'Cabinet', 'parent_type' => 'location', 'parent_id' => $location, 'equipment_type_id' => $type->id];
    $equipment = (new Equipment($values))->forceFill(['organization_id' => $first->id]);
    $equipment->save();
    expect(fn () => DB::transaction(fn () => (new Equipment([...$values, 'parent_id' => $secondLocation]))->forceFill(['organization_id' => $second->id])->save()))->toThrow(QueryException::class);
    expect(fn () => DB::transaction(fn () => (new EquipmentSection(['equipment_id' => $equipment->id, 'section' => 'left']))->forceFill(['organization_id' => $second->id])->save()))->toThrow(QueryException::class);
    expect(Equipment::forOrganization($second)->count())->toBe(0)->and(EquipmentSection::forOrganization($second)->count())->toBe(0);
});
