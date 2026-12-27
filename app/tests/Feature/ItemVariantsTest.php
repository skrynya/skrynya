<?php

use App\Authorization\PermissionSet;
use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Models\Items\ItemVariantGroup;
use App\Services\Items\ItemVariants;
use App\Services\Items\ItemWriter;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

beforeEach(function () {
    $this->org = Organization::create(['name' => 'Tools']);
    $this->rights = new PermissionSet(['items.view', 'items.edit', 'custom_attributes.view']);
    $this->families = app(ItemVariants::class);
    $this->axis = fn ($code, $type = 'text', $scope = null) => CustomAttribute::forceCreate(['organization_id' => ($scope ?? $this->org)->id, 'name' => ucfirst($code), 'code' => $code, 'type' => $type, 'is_active' => true]);
    $this->variant = fn ($name, array $values = [], $scope = null) => Item::forceCreate(['organization_id' => ($scope ?? $this->org)->id, 'name' => $name, 'total_quantity' => 3, 'extra' => $values]);
});

it('groups independent stock items without creating another inventory item or altering stock', function () {
    $size = ($this->axis)('size', 'number');
    $coated = ($this->axis)('coated', 'boolean');
    $small = ($this->variant)('Small', ['size' => 0, 'coated' => false]);
    $large = ($this->variant)('Large', ['size' => 2, 'coated' => false, 'private_property' => 'not an axis']);
    $group = $this->families->save($this->org, $this->rights, $small->id, ['name' => 'Fasteners', 'axis_ids' => [$size->id, $coated->id]])['group'];
    $result = $this->families->save($this->org, $this->rights, $large->id, ['group_id' => $group['id']])['group'];
    expect(Item::count())->toBe(2)
        ->and($result['axis_ids'])->toBe([$size->id, $coated->id])
        ->and(array_column($result['variants'], 'name'))->toBe(['Large', 'Small'])
        ->and($result['variants'][0]['values'])->toEqual(['size' => 2, 'coated' => false])
        ->and($small->fresh()->total_quantity)->toBe('3.0000')
        ->and($this->families->groups($this->org)[0]['id'])->toBe($group['id']);
    $signature = $small->fresh()->variant_signature;
    $updated = $this->families->save($this->org, $this->rights, $small->id, ['group_id' => $group['id'], 'name' => 'Bolts', 'axis_ids' => [$coated->id, $size->id]])['group'];
    expect($updated['name'])->toBe('Bolts')->and($small->fresh()->variant_signature)->toBe($signature);
    expect($this->families->save($this->org, $this->rights, $small->id, ['group_id' => null]))->toBe(['group' => null]);
    expect($small->fresh()->variant_group_id)->toBeNull()->and($small->fresh()->variant_signature)->toBeNull()->and($small->fresh()->total_quantity)->toBe('3.0000');
});

it('rejects equivalent typed combinations, missing values, and duplicate ordinary edits without partial changes', function () {
    $size = ($this->axis)('size', 'number');
    $color = ($this->axis)('shade', 'color');
    $one = ($this->variant)('One', ['size' => 2, 'shade' => '#ABCDEF']);
    $two = ($this->variant)('Two', ['size' => '2.00', 'shade' => '#abcdef']);
    $three = ($this->variant)('Three', ['size' => 3, 'shade' => '#abcdef']);
    $none = ($this->variant)('None');
    $id = $this->families->save($this->org, $this->rights, $one->id, ['name' => 'Group', 'axis_ids' => [$size->id, $color->id]])['group']['id'];
    foreach ([$two, $none] as $invalid) {
        expect(fn () => $this->families->save($this->org, $this->rights, $invalid->id, ['group_id' => $id]))->toThrow(ValidationException::class);
        expect($invalid->fresh()->variant_group_id)->toBeNull();
    }
    $this->families->save($this->org, $this->rights, $three->id, ['group_id' => $id]);
    $signature = $three->fresh()->variant_signature;
    expect(fn () => app(ItemWriter::class)->save($this->org, $this->rights, ['attributes' => ['size' => '2.0']], $three->id))->toThrow(ValidationException::class);
    expect($three->fresh()->getExtraArray()['size'])->toBe(3)->and($three->fresh()->variant_signature)->toBe($signature);
    expect(fn () => $this->families->save($this->org, $this->rights, $one->id, ['group_id' => $id, 'name' => 'Rolled back', 'axis_ids' => [$color->id]]))->toThrow(ValidationException::class);
    expect(ItemVariantGroup::findOrFail($id)->name)->toBe('Group')->and($three->fresh()->variant_signature)->toBe($signature);
});

it('validates organization, permissions, applicable scalar axes and only edits metadata from a family member', function () {
    $other = Organization::create(['name' => 'Elsewhere']);
    $local = ($this->axis)('color');
    $scoped = ($this->axis)('specific');
    $multi = ($this->axis)('many', 'multi_select');
    $foreignAxis = ($this->axis)('foreign', 'text', $other);
    $category = Category::forceCreate(['organization_id' => $this->org->id, 'name' => 'Applies here']);
    $scoped->categories()->syncWithPivotValues([$category->id], ['organization_id' => $this->org->id]);
    $one = ($this->variant)('One', ['color' => 'red', 'specific' => 'stale']);
    $two = ($this->variant)('Two', ['color' => 'green']);
    $foreign = ($this->variant)('Foreign', [], $other);
    foreach ([[], [$local->id, $local->id], [$multi->id], [$foreignAxis->id], [$scoped->id]] as $axes) {
        expect(fn () => $this->families->save($this->org, $this->rights, $one->id, ['name' => 'Bad', 'axis_ids' => $axes]))->toThrow(ValidationException::class);
    }
    expect(ItemVariantGroup::count())->toBe(0)->and(array_column($this->families->axes($this->org), 'id'))->not->toContain($multi->id, $foreignAxis->id);
    $data = ['name' => 'Group', 'axis_ids' => [$local->id]];
    expect(fn () => $this->families->save($this->org, new PermissionSet(['items.view', 'items.edit']), $one->id, $data))->toThrow(HttpException::class);
    expect(fn () => $this->families->save($this->org, $this->rights, $foreign->id, $data))->toThrow(ModelNotFoundException::class);
    $id = $this->families->save($this->org, $this->rights, $one->id, $data)['group']['id'];
    expect($this->families->groups($other))->toBe([]);
    expect(fn () => $this->families->save($other, $this->rights, $foreign->id, ['group_id' => $id]))->toThrow(ModelNotFoundException::class);
    expect(fn () => $this->families->save($this->org, $this->rights, $two->id, ['group_id' => $id, 'name' => 'Other']))->toThrow(ValidationException::class);
    expect(fn () => DB::transaction(fn () => DB::table('items')->where('id', $foreign->id)->update(['variant_group_id' => $id, 'variant_signature' => str_repeat('0', 64)])))->toThrow(QueryException::class);
});

it('enforces unique combinations on unsaved items and never attaches a bundle as a variant', function () {
    $axis = ($this->axis)('size');
    $member = ($this->variant)('First', ['size' => 'S']);
    $id = $this->families->save($this->org, $this->rights, $member->id, ['name' => 'Shirts', 'axis_ids' => [$axis->id]])['group']['id'];
    $writer = app(ItemWriter::class);
    $created = $writer->save($this->org, $this->rights, ['name' => 'Medium', 'variant_group_id' => $id, 'attributes' => ['size' => 'M']]);
    expect($created->variant_group_id)->toBe($id)->and($created->variant_signature)->not->toBeNull();
    expect(fn () => $writer->save($this->org, $this->rights, ['name' => 'Duplicate', 'variant_group_id' => $id, 'attributes' => ['size' => 'S']]))->toThrow(ValidationException::class);
    $bundle = Item::forceCreate(['organization_id' => $this->org->id, 'name' => 'Virtual kit', 'total_quantity' => 0, 'bundle_mode' => 'virtual', 'extra' => ['size' => 'L']]);
    expect(fn () => $this->families->save($this->org, $this->rights, $bundle->id, ['group_id' => $id]))->toThrow(ValidationException::class);
    expect($bundle->fresh()->variant_group_id)->toBeNull()->and(ItemVariantGroup::findOrFail($id)->variants()->count())->toBe(2);
    expect(fn () => DB::transaction(fn () => DB::table('items')->where('id', $created->id)->update(['variant_signature' => $member->fresh()->variant_signature])))->toThrow(QueryException::class);
    expect(fn () => DB::transaction(fn () => DB::table('items')->where('id', $created->id)->update(['variant_signature' => null])))->toThrow(QueryException::class);
});

it('can roll the family migration back and reapply it with either the new or original items baseline', function () {
    $migration = require database_path('migrations/0001_01_01_000048_create_item_variant_groups_table.php');
    $schema = Schema::class;
    $migration->down();
    expect($schema::hasColumns('items', ['variant_group_id', 'variant_signature']))->toBeTrue()
        ->and($schema::hasTable('item_variant_groups'))->toBeFalse();
    $migration->up();

    // Emulate a development database whose original items migration predates variants.
    $migration->down();
    $schema::table('items', function (Blueprint $table): void {
        $table->dropCheck('items_variant_membership_check');
        $table->dropUnique('items_variant_combination_unique');
        $table->dropColumn(['variant_group_id', 'variant_signature']);
    });
    $migration->up();
    expect($schema::hasTable('item_variant_groups'))->toBeTrue()
        ->and($schema::hasColumns('items', ['variant_group_id', 'variant_signature']))->toBeTrue();

    $axis = ($this->axis)('finish');
    $member = ($this->variant)('Painted tool', ['finish' => 'green']);
    $this->families->save($this->org, $this->rights, $member->id, ['name' => 'Tools', 'axis_ids' => [$axis->id]]);
    expect(fn () => $migration->down())->toThrow(RuntimeException::class);
    expect($schema::hasTable('item_variant_groups'))->toBeTrue()
        ->and($member->fresh()->variant_group_id)->not->toBeNull();
    expect(fn () => DB::transaction(fn () => DB::table('items')->where('id', $member->id)->update(['variant_signature' => null])))->toThrow(QueryException::class);
    $this->families->save($this->org, $this->rights, $member->id, ['group_id' => null]);
    $migration->down();
    $migration->up();
    expect($member->fresh()->variant_group_id)->toBeNull();
});
