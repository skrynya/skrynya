<?php

use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Measurements\Dimension;
use Skrynya\Laravel\Measurements\Enums\DimensionUnit;
use Skrynya\Laravel\Measurements\Thickness;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Shortflake;
use Tests\Fixtures\PackageMeasurementsExample;

it('preserves the inventory JSON measurement schema through the package macros', function (): void {
    $tables = ['rooms', 'containers', 'equipments', 'equipment_sections', 'shelfs'];
    $columns = DB::table('information_schema.columns')
        ->where('table_schema', 'public')
        ->whereIn('table_name', $tables)
        ->whereIn('column_name', ['dimension', 'thickness'])
        ->get();

    expect($columns->where('column_name', 'dimension')->pluck('table_name')->sort()->values()->all())
        ->toBe(['containers', 'equipment_sections', 'equipments', 'rooms', 'shelfs'])
        ->and($columns->where('column_name', 'thickness')->pluck('table_name')->sort()->values()->all())
        ->toBe(['equipment_sections', 'equipments', 'shelfs']);
    foreach ($columns as $column) {
        expect($column->data_type)->toBe('json')
            ->and($column->is_nullable)->toBe('YES')
            ->and($column->column_default)->toBe("'{}'::json");
    }
});

it('stores and reads exact Measurements package values from PostgreSQL inventory tables', function (): void {
    $organization = Organization::factory()->create();
    $ids = app(Shortflake::class);
    $location = $ids->next();
    DB::table('locations')->insert([
        'id' => $location, 'organization_id' => $organization->id, 'name' => 'Home',
        'code' => 'home', 'type' => 'internal', 'icon' => 'home',
    ]);

    $equipment = PackageMeasurementsExample::create([
        'id' => $ids->next(), 'organization_id' => $organization->id,
        'code' => 'CAB-1', 'friendly_name' => 'Cabinet', 'type' => 'cabinet',
        'parent_type' => 'location', 'parent_id' => $location,
        'dimension' => new Dimension('120', '200', '60', DimensionUnit::CM),
        'thickness' => new Thickness('0.08', DimensionUnit::MM),
    ])->fresh();

    expect($equipment->dimension->toM()->width)->toBe('1.2')
        ->and($equipment->dimension->getVolumeInLiters())->toBe('1440')
        ->and($equipment->thickness->convertTo(DimensionUnit::CM)->thickness)->toBe('0.008')
        ->and($equipment->toArray()['thickness'])->toBe(['thickness' => '0.08', 'unit' => 'mm']);

    $raw = DB::table('equipments')->where('id', $equipment->id)->first();
    expect(json_decode($raw->dimension, true)['width'])->toBe('120')
        ->and(json_decode($raw->thickness, true)['thickness'])->toBe('0.08');
});
