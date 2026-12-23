<?php

use App\Models\Storage\Container;
use App\Models\Storage\ContainerType;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Measurements\Dimension;
use Skrynya\Laravel\Organizations\Models\Organization;

it('stores physical containers with dimensions, translated names and nested relations', function (): void {
    $organization = Organization::factory()->create();
    $type = (new ContainerType(['name' => 'Box', 'code' => 'box']))->forceFill(['organization_id' => $organization->id]);
    $type->save();
    $parent = new Container(['code' => 'BOX-1', 'friendly_name' => 'Box', 'container_type_id' => $type->id, 'dimension' => ['width' => 20, 'height' => 10, 'length' => 30, 'unit' => 'cm'], 'translations' => ['uk' => ['friendly_name' => 'Коробка']]]);
    $parent->forceFill(['organization_id' => $organization->id])->save();
    $child = new Container(['code' => 'BOX-2', 'friendly_name' => 'Inner box', 'parent_container_id' => $parent->id, 'container_type_id' => $type->id]);
    $child->forceFill(['organization_id' => $organization->id])->save();

    $parent->refresh();
    expect($parent->id)->toBeGreaterThan(0)->toBeLessThanOrEqual(9007199254740991)
        ->and($parent->dimension)->toBeInstanceOf(Dimension::class)
        ->and((float) $parent->dimension->width)->toBe(20.0)
        ->and($parent->getTranslation('friendly_name', 'uk'))->toBe('Коробка')
        ->and($parent->containerType->is($type))->toBeTrue()
        ->and($parent->children->modelKeys())->toBe([$child->id])
        ->and($child->parentContainer->is($parent))->toBeTrue()
        ->and($type->containers()->count())->toBe(2);
});

it('rejects container types and parents from another organization', function (): void {
    $first = Organization::factory()->create();
    $second = Organization::factory()->create();
    $type = (new ContainerType(['name' => 'Box', 'code' => 'box']))->forceFill(['organization_id' => $first->id]);
    $type->save();
    $parent = (new Container(['code' => 'PARENT', 'friendly_name' => 'Parent']))->forceFill(['organization_id' => $first->id]);
    $parent->save();

    foreach ([['container_type_id' => $type->id], ['parent_container_id' => $parent->id]] as $link) {
        expect(fn () => DB::transaction(fn () => (new Container(['code' => 'INVALID', 'friendly_name' => 'Invalid', ...$link]))->forceFill(['organization_id' => $second->id])->save()))
            ->toThrow(QueryException::class);
    }
    expect(Container::forOrganization($second)->count())->toBe(0);
});
