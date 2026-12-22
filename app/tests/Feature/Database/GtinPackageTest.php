<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Skrynya\Laravel\Gtin\Exceptions\InvalidGtinException;
use Skrynya\Laravel\Gtin\Gtin;
use Skrynya\Laravel\Gtin\Rules\GtinRule;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Shortflake;
use Tests\Fixtures\PackageGtinExample;

it('allows all GTIN lengths in the inventory schema without dropping leading zeroes', function (): void {
    $organization = Organization::factory()->create();
    $generator = app(Shortflake::class);
    $column = DB::table('information_schema.columns')->where('table_schema', 'public')
        ->where('table_name', 'items')->where('column_name', 'ean')->first();

    expect($column->character_maximum_length)->toBe(14)
        ->and($column->is_nullable)->toBe('YES');

    foreach (['96385074', '036000291452', '0036000291452', '10036000291459'] as $code) {
        expect(Validator::make(['ean' => $code], ['ean' => new GtinRule])->passes())->toBeTrue();
        $item = PackageGtinExample::create([
            'id' => $generator->next(), 'organization_id' => $organization->id,
            'name' => 'Item '.$code, 'ean' => $code,
        ])->fresh();

        expect($item->ean)->toBeInstanceOf(Gtin::class)
            ->and($item->ean->isValid())->toBeTrue()
            ->and($item->toArray()['ean'])->toBe($code);
        $this->assertDatabaseHas('items', ['id' => $item->id, 'ean' => $code]);
    }
    expect((new Gtin('036000291452'))->equivalentTo('0036000291452'))->toBeTrue();
});

it('rejects bad check digits and preserves legacy values without rewriting them', function (): void {
    $organization = Organization::factory()->create();
    $id = app(Shortflake::class)->next();
    expect(fn () => PackageGtinExample::create([
        'id' => $id, 'organization_id' => $organization->id, 'name' => 'Bad',
        'ean' => '036000291453',
    ]))->toThrow(InvalidGtinException::class);

    DB::table('items')->insert([
        'id' => $id, 'organization_id' => $organization->id, 'name' => 'Legacy', 'ean' => '12345',
    ]);
    $record = PackageGtinExample::findOrFail($id);
    expect($record->ean->isValid())->toBeFalse();
    $record->update(['name' => 'Renamed']);
    $this->assertDatabaseHas('items', ['id' => $id, 'ean' => '12345', 'name' => 'Renamed']);
});
