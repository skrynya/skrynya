<?php

use App\Authorization\PermissionSet;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Services\Items\ItemAttributeFacets;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\Organization;

it('aggregates contextual facets on the database preserving literal dynamic keys and guarded array expansion', function () {
    $org = Organization::create(['name' => 'Local']);
    $foreign = Organization::create(['name' => 'Foreign']);
    $attribute = fn (string $code, string $type, array $options = []) => CustomAttribute::forceCreate([
        'organization_id' => $org->id, 'name' => $code, 'code' => $code, 'type' => $type, 'options' => $options,
    ]);
    $material = $attribute('material', 'select', ['Steel', 'Wood', 'Cotton']);
    $material->forceFill(['extra' => [
        'option_icons' => ['Steel' => 'hammer'],
        'option_colors' => ['Steel' => '#123456', 'Cotton' => '#ffffff'],
        'option_foreground_colors' => ['Steel' => '#abcdef'],
    ]])->save();
    $hyphen = $attribute('finish-code', 'select', ['Gloss']);
    $numeric = $attribute('123', 'select', ['Medium']);
    $flag = $attribute('waterproof', 'boolean');
    $features = $attribute('features', 'multi_select', ['Light', 'Strong', 'Other']);
    $foreignAttribute = CustomAttribute::forceCreate(['organization_id' => $foreign->id, 'name' => 'Private', 'code' => 'private', 'type' => 'select', 'options' => ['Secret']]);
    $definitions = new Collection([$material, $hyphen, $numeric, $flag, $features, $foreignAttribute]);
    $item = fn (string $name, array $extra, ?Organization $scope = null) => Item::forceCreate(['organization_id' => ($scope ?? $org)->id, 'name' => $name, 'extra' => $extra]);

    $item('Hammer', ['material' => 'Steel', 'finish-code' => 'Gloss', '123' => 'Medium', 'waterproof' => true, 'features' => ['Strong', 'Light']]);
    $item('Saw', ['material' => 'Steel', 'finish-code' => 'Gloss', 'waterproof' => false, 'features' => ['Strong']]);
    $item('Shirt', ['material' => 'Cotton', 'waterproof' => false, 'features' => ['Light']]);
    // Legacy scalars, objects, and null are not arrays; do not expand/count them.
    $item('Legacy', ['material' => null, 'features' => 'Other']);
    $item('Malformed', ['features' => ['key' => 'Other']]);
    $item('Foreign', ['material' => 'Wood', 'features' => ['Other'], 'waterproof' => true, '123' => 'Medium', 'private' => 'Secret'], $foreign);

    $facets = app(ItemAttributeFacets::class);
    $rights = new PermissionSet(['custom_attributes.view', 'items.view']);
    $filters = ['search' => '', 'sort' => 'newest', 'stock' => null, 'barcode' => null];
    $counts = fn (array $groups, string $code): array => collect(collect($groups)->firstWhere('key', 'attribute__'.$code)['options'] ?? [])->whereNotNull('value')->pluck('count', 'value')->all();

    DB::enableQueryLog();
    DB::flushQueryLog();
    try {
        $all = $facets->groups($org, $rights, $definitions, $filters);
        expect(DB::getQueryLog())->toHaveCount(5);
        DB::flushQueryLog();
        expect($facets->groups($org, new PermissionSet(['items.view']), $definitions, $filters))->toBe([]);
        expect(DB::getQueryLog())->toBe([]);
    } finally {
        DB::disableQueryLog();
    }

    expect($counts($all, 'material'))->toBe(['Steel' => 2, 'Cotton' => 1])
        ->and($counts($all, 'finish-code'))->toBe(['Gloss' => 2])
        ->and($counts($all, '123'))->toBe(['Medium' => 1])
        ->and($counts($all, 'waterproof'))->toBe(['true' => 1, 'false' => 2])
        ->and($counts($all, 'features'))->toBe(['Light' => 2, 'Strong' => 2])
        ->and($counts($all, 'private'))->toBe([]);

    $materialOptions = collect(collect($all)->firstWhere('key', 'attribute__material')['options'])->keyBy('value');
    expect($materialOptions['Steel'])->toMatchArray(['icon' => 'hammer', 'color' => '#123456', 'foregroundColor' => '#abcdef', 'colorMode' => 'fill'])
        ->and($materialOptions['Cotton']['color'])->toBe('#ffffff')
        ->and($materialOptions['Cotton'])->not->toHaveKey('colorMode');

    $matching = $facets->groups($org, $rights, $definitions, [...$filters, 'attribute__features' => 'Strong', 'attribute__material' => 'Wood']);
    expect($counts($matching, 'material'))->toBe(['Steel' => 2, 'Wood' => 0])
        ->and($counts($matching, 'features'))->toBe(['Strong' => 0])
        ->and($counts($matching, 'waterproof'))->toBe([]);
});
