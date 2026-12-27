<?php

use App\Authorization\PermissionSet;
use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Models\Items\ItemType;
use App\Services\Items\ItemAttributeValues;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\LocalizationData\Models\Currency;
use Skrynya\Laravel\Organizations\Models\Organization;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('validates all reference attributes in one query per dictionary and updates Extra only after complete validation', function () {
    $org = Organization::create(['name' => 'Local']);
    Country::create(['code' => 'UA', 'name' => 'Ukraine']);
    Country::create(['code' => 'DE', 'name' => 'Germany']);
    Currency::create(['code' => 'UAH', 'name' => 'Hryvnia']);
    Currency::create(['code' => 'EUR', 'name' => 'Euro']);
    foreach (['origin' => 'country', 'destination' => 'country', 'settlement' => 'currency', 'purchase_currency' => 'currency', 'coated' => 'boolean', 'weight' => 'number', 'notes' => 'text', 'color' => 'color', 'dimensions' => 'dimension'] as $code => $type) {
        CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => $code, 'code' => $code, 'type' => $type]);
    }
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Tool', 'extra' => ['batch_number' => 'B1', 'private' => ['keep' => true], 'notes' => 'old', 'weight' => 4]]);
    $attributes = app(ItemAttributeValues::class);
    $definitions = $attributes->definitions($org);
    $rights = new PermissionSet(['custom_attributes.view']);
    $input = ['origin' => 'UA', 'destination' => 'DE', 'settlement' => 'UAH', 'purchase_currency' => 'EUR', 'notes' => null, 'coated' => 'false', 'weight' => '0.5', 'color' => '#ABCDEF', 'dimensions' => ['width' => 10, 'unit' => 'cm']];
    DB::enableQueryLog();
    DB::flushQueryLog();
    try {
        $attributes->write($item, $definitions, $rights, ['attributes' => $input], [], [], null);
        expect(DB::getQueryLog())->toHaveCount(2);
    } finally {
        DB::disableQueryLog();
    }
    expect($item->getExtraArray())->toMatchArray(['batch_number' => 'B1', 'private' => ['keep' => true], 'origin' => 'UA', 'destination' => 'DE', 'settlement' => 'UAH', 'purchase_currency' => 'EUR', 'coated' => false, 'weight' => 0.5, 'color' => '#abcdef'])
        ->and($item->hasExtraKey('notes'))->toBeFalse()
        ->and($item->getExtraKey('dimensions.width'))->toEqual(10);
    $item->save();
    $previous = $item->getExtraArray();
    $invalid = ['origin' => 'XX', 'destination' => [], 'settlement' => 'ZZZ', 'weight' => 5, 'dimensions' => ['width' => -1, 'unit' => 'cm']];
    try {
        $attributes->write($item, $definitions, $rights, ['attributes' => $invalid], [], [], null);
        $this->fail('Invalid attribute data was accepted.');
    } catch (ValidationException $error) {
        expect(array_keys($error->errors()))->toContain('attributes.origin', 'attributes.destination', 'attributes.settlement', 'attributes.dimensions.width')
            ->and($error->validator->failed()['attributes.origin'])->toHaveKey('Exists')
            ->and($error->validator->failed()['attributes.settlement'])->toHaveKey('Exists');
    }
    expect($item->getExtraArray())->toEqual($previous)
        ->and($item->fresh()->getExtraArray())->toEqual($previous);
    $attributes->write($item, $definitions, $rights, ['attributes' => ['origin' => 'DE']], [], [], null);
    expect($item->getExtraArray())->toMatchArray(['origin' => 'DE', 'weight' => 0.5, 'private' => ['keep' => true]]);
    expect(fn () => $attributes->write($item, $definitions, new PermissionSet([]), ['attributes' => ['origin' => 'UA']], [], [], null))->toThrow(HttpException::class);
});

it('preserves scope applicability and only exposes authorized choices including legacy item types', function () {
    $org = Organization::create(['name' => 'Local']);
    $other = Organization::create(['name' => 'Elsewhere']);
    $category = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Tools']);
    $type = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Regular', 'code' => 'regular']);
    $visible = CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Finish', 'code' => 'finish', 'type' => 'select', 'options' => ['Red', 'Green'], 'item_types' => ['regular'], 'default_value' => 'Red']);
    $visible->applicableItemTypes()->syncWithPivotValues([$type->id], ['organization_id' => $org->id]);
    $hidden = CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Other', 'code' => 'other', 'type' => 'text']);
    $hidden->categories()->syncWithPivotValues([$category->id], ['organization_id' => $org->id]);
    $foreign = CustomAttribute::forceCreate(['organization_id' => $other->id, 'name' => 'Foreign', 'code' => 'foreign', 'type' => 'text']);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Reserved', 'code' => 'batch_number', 'type' => 'text']);
    $attributes = app(ItemAttributeValues::class);
    $definitions = $attributes->definitions($org);
    $visible = $definitions->findOrFail($visible->id);
    $hidden = $definitions->findOrFail($hidden->id);
    $choices = ['item_type_id' => [['value' => $type->id, 'code' => 'regular']]];
    expect($attributes->fields($definitions, $choices))->toHaveCount(1)
        ->and($attributes->fields($definitions, $choices)[0]['props']['visibleWhenAny'])->toBe(['item_type_id' => [$type->id]])
        ->and($attributes->applies($visible, [], [], $type))->toBeTrue()
        ->and($attributes->applies($hidden, [$category->id], [], null))->toBeTrue()
        ->and($attributes->applies($hidden, [], [], $type))->toBeFalse();
    $new = (new Item)->organization()->associate($org);
    $attributes->write($new, $definitions, new PermissionSet(['custom_attributes.view']), [], [], [], $type);
    expect($new->getExtraKey('finish'))->toBe('Red');
    $definitions->push($foreign);
    expect(fn () => $attributes->write($new, $definitions, new PermissionSet(['custom_attributes.view']), ['attributes' => ['foreign' => 'invalid']], [], [], $type))->toThrow(ValidationException::class);
    expect(fn () => $attributes->write($new, $definitions, new PermissionSet(['custom_attributes.view']), ['attributes' => ['other' => 'invalid']], [], [], $type))->toThrow(ValidationException::class);
});
