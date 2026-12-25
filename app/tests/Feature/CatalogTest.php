<?php

use App\Authorization\PermissionSet;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Models\Items\ItemType;
use App\Models\Items\Tag;
use App\Models\User;
use App\Services\Catalog\CatalogDirectory;
use App\Services\Catalog\CatalogKind;
use App\Services\Catalog\CategoryHierarchy;
use App\Services\Inventory\InventoryMedia;
use App\Services\Organizations\OrganizationWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Skrynya\Laravel\Shortflake\Shortflake;
use Tests\Support\ApiContractShape;

function catalogOwner(): array
{
    $names = ['items.view', 'custom_attributes.view', 'custom_attributes.edit'];
    foreach (['brands', 'categories', 'tags'] as $kind) {
        foreach (['view', 'create', 'edit', 'delete'] as $action) {
            $names[] = $kind.'.'.$action;
        }
    }
    foreach ($names as $name) {
        OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Catalog organization']);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $names)->pluck('id'));

    return [$user, $org];
}

it('creates, finds, edits and navigates scoped catalogs with translated names and relations', function () {
    [$user, $org] = catalogOwner();
    $attribute = CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Material', 'code' => 'material', 'type' => 'text', 'icon' => 'tag']);
    $this->actingAs($user);
    $user->setExtraKey('locale', 'uk')->save();
    $this->post('/brands/'.$org->id, ['name' => 'Acme', 'color' => '#445566', 'translations' => ['uk' => ['name' => 'Акме']]])->assertSessionHasNoErrors();
    $brand = Brand::query()->sole();
    $this->post('/categories/'.$org->id, ['name' => 'Tools', 'brand_ids' => [$brand->id], 'custom_attribute_ids' => [$attribute->id]])->assertSessionHasNoErrors();
    $parent = Category::query()->sole();
    $this->post('/categories/'.$org->id, ['name' => 'Hand tools', 'parent_id' => $parent->id])->assertSessionHasNoErrors();
    $child = Category::where('parent_id', $parent->id)->sole();
    $this->post('/tags/'.$org->id, ['name' => 'Favorite', 'custom_attribute_ids' => [$attribute->id]])->assertSessionHasNoErrors();
    $tag = Tag::query()->sole();
    expect($brand->categories()->get()->modelKeys())->toBe([$parent->id]);
    expect($parent->customAttributes()->count())->toBe(1)->and($tag->customAttributes()->count())->toBe(1);
    $this->get('/brands/'.$org->id.'?search='.urlencode('Акме'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('catalog/Index')->where('kind', 'brands')->where('records.total', 1)->where('records.data.0.name', 'Акме')->where('records.data.0.colorMode', 'icon'));
    $this->get('/categories/'.$org->id.'?parent=root')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1));
    $this->get('/categories/'.$org->id.'/'.$parent->id.'?section=children')->assertOk()->assertInertia(fn (Assert $page) => $page->component('catalog/Show')->where('activeSection', 'children')->where('sections.children.data.0.id', $child->id));
    $this->get('/categories/'.$org->id.'/'.$parent->id.'?section=brands')->assertOk()->assertInertia(fn (Assert $page) => $page->where('sections.brands.data.0.color', '#445566')->where('sections.brands.data.0.colorMode', 'icon'));
    $this->get('/brands/'.$org->id.'/'.$brand->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('record.colorMode', 'icon'));
    $this->get('/tags/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.data.0.colorMode', 'fill'));
    $this->get('/tags/'.$org->id.'/'.$tag->id.'?section=customAttributes')->assertOk()->assertInertia(fn (Assert $page) => $page->where('sections.customAttributes.data.0.id', $attribute->id));
    $origin = url('/brands/'.$org->id.'?sort=newest');
    $this->from($origin)->patch('/brands/'.$org->id.'/'.$brand->id, ['name' => 'Renamed'])->assertSessionHasNoErrors()->assertRedirect($origin);
    expect($brand->fresh()->getTranslation('name', 'uk'))->toBe('Акме')->and($brand->categories()->count())->toBe(1);
    $this->patchJson('/categories/'.$org->id.'/'.$parent->id, ['parent_id' => $child->id])->assertUnprocessable()->assertJsonValidationErrors('parent_id');
    $this->deleteJson('/categories/'.$org->id.'/'.$parent->id)->assertUnprocessable();
    $this->delete('/categories/'.$org->id.'/'.$child->id)->assertSessionHasNoErrors();
    $this->delete('/tags/'.$org->id.'/'.$tag->id)->assertSessionHasNoErrors();
    $this->assertModelMissing($tag);
});

it('rejects cross-organization links and preserves protected relations with scoped permissions', function () {
    [$user, $org] = catalogOwner();
    [, $outside] = catalogOwner();
    $foreign = Category::forceCreate(['organization_id' => $outside->id, 'name' => 'Foreign']);
    $category = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Local']);
    $attribute = CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Material', 'code' => 'material', 'type' => 'text', 'icon' => 'tag']);
    $this->actingAs($user);
    $this->postJson('/brands/'.$org->id, ['name' => 'Brand', 'category_ids' => [$foreign->id]])->assertUnprocessable()->assertJsonValidationErrors('category_ids');
    $this->patchJson('/categories/'.$org->id.'/'.$category->id, ['parent_id' => $foreign->id])->assertUnprocessable()->assertJsonValidationErrors('parent_id');
    $this->get('/categories/'.$outside->id)->assertNotFound();
    $this->post('/tags/'.$org->id, ['name' => 'Protected', 'custom_attribute_ids' => [$attribute->id]])->assertSessionHasNoErrors();
    $tag = Tag::query()->sole();
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['tags.view', 'tags.edit', 'custom_attributes.view'])->pluck('id'));
    $this->patchJson('/tags/'.$org->id.'/'.$tag->id, ['custom_attribute_ids' => []])->assertForbidden();
    $this->patch('/tags/'.$org->id.'/'.$tag->id, ['name' => 'Still linked'])->assertSessionHasNoErrors();
    expect($tag->customAttributes()->count())->toBe(1);
});

it('exposes separate compact and detail API contracts for brands categories and tags', function () {
    [$user, $org] = catalogOwner();
    $this->withToken($user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken);
    foreach (['brands', 'categories', 'tags'] as $kind) {
        $path = '/organizations/{organization}/'.$kind;
        $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/'.$kind;
        $created = $this->postJson($base, ['name' => 'New '.$kind])->assertCreated();
        ApiContractShape::assert($created, $path, 'post');
        $id = $created->json('data.id');
        ApiContractShape::assert($this->getJson($base)->assertOk()->assertJsonMissingPath('data.0.translations'), $path);
        ApiContractShape::assert($this->getJson($base.'/'.$id)->assertOk(), $path.'/{record}');
        ApiContractShape::assert($this->patchJson($base.'/'.$id, ['name' => 'Changed '.$kind])->assertOk(), $path.'/{record}', 'patch');
        $this->deleteJson($base.'/'.$id)->assertNoContent();
    }
});

it('stores and serves scoped catalog images through the common inventory media contract', function () {
    [$user, $org] = catalogOwner();
    Storage::fake('local');
    $this->actingAs($user);
    $image = imagecreatetruecolor(8, 8);
    ob_start();
    imagepng($image);
    $data = 'data:image/png;base64,'.base64_encode(ob_get_clean());
    foreach (['brands' => Brand::class, 'categories' => Category::class] as $kind => $model) {
        $this->post('/'.$kind.'/'.$org->id, ['name' => 'Photo', 'image' => $data])->assertSessionHasNoErrors();
        $record = $model::query()->sole();
        expect($record)->toBeInstanceOf(InventoryMediaOwner::class)->and($record->inventoryMediaFields())->toBe(['image']);
        $media = app(InventoryMedia::class);
        expect($media->validPath($record, $record->image))->toBeTrue();
        Storage::disk('local')->assertExists($record->image);
        $this->get($media->url($record, 'image'))->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->patch('/'.$kind.'/'.$org->id.'/'.$record->id, ['image' => null])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($record->image);
    }
});

it('protects references assigned to inventory and provides legacy usage and color filters', function () {
    [$user, $org] = catalogOwner();
    $brand = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Used brand', 'color' => '#112233']);
    Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Unused brand', 'color' => '#445566']);
    $category = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Used category']);
    $tag = Tag::forceCreate(['organization_id' => $org->id, 'name' => 'Used tag']);
    $type = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Common', 'code' => 'common', 'icon' => 'package', 'color' => '#ffffff']);
    $item = Item::forceCreate(['organization_id' => $org->id, 'item_type_id' => $type->id, 'brand_id' => $brand->id, 'name' => 'Tool', 'icon' => 'package']);
    $category->items()->syncWithPivotValues([$item->id], ['organization_id' => $org->id]);
    $tag->items()->syncWithPivotValues([$item->id], ['organization_id' => $org->id]);
    $this->actingAs($user);
    foreach (['brands' => $brand, 'categories' => $category, 'tags' => $tag] as $kind => $record) {
        $this->deleteJson('/'.$kind.'/'.$org->id.'/'.$record->id)->assertUnprocessable();
        $this->get('/'.$kind.'/'.$org->id.'?usage=used')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1)->where('records.data.0.id', $record->id));
    }
    $this->get('/brands/'.$org->id.'?color=%23112233')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1)->where('records.data.0.id', $brand->id));
});

it('groups many exact color shades into bounded localized families without mixing organizations', function () {
    [$user, $org] = catalogOwner();
    [, $other] = catalogOwner();
    foreach (['#112233', '#0000ff', '#2563eb', '#001090', '#FF0000', '#cc1212', '#ffffff', '#111111', '#666666', '#8B4513', '#f0a0a0'] as $index => $color) {
        Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Brand '.$index, 'color' => $color]);
    }
    Brand::forceCreate(['organization_id' => $other->id, 'name' => 'Foreign blue', 'color' => '#0000ff']);
    Tag::forceCreate(['organization_id' => $org->id, 'name' => 'Red tag', 'color' => '#cc0000']);
    $user->setExtraKey('locale', 'uk')->save();
    $this->actingAs($user);
    $base = '/brands/'.$org->id;
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page->where('filterGroups', function ($groups) {
        $options = collect(collect($groups)->firstWhere('key', 'color_family')['options'])->keyBy('value');

        return $options->count() === 8
            && $options['blue']['count'] === 4
            && $options['blue']['label'] === 'Синій'
            && $options['red']['count'] === 2
            && $options['brown']['count'] === 1
            && $options['pink']['count'] === 1
            && ! $options->has('#0000ff');
    }));
    $this->get($base.'?color_family=blue')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 4)->where('filters.color_family', 'blue'));
    $this->get($base.'?color_family=red')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 2));
    $this->get('/tags/'.$org->id.'?color_family=red')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1));
    $this->getJson($base.'?color_family=made-up')->assertUnprocessable();
    $this->withToken($user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken);
    $api = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/brands';
    $this->getJson($api.'?color_family=blue')->assertOk()->assertJsonPath('pagination.total', 4);
    $this->getJson($api.'?color=%230000ff')->assertOk()->assertJsonPath('pagination.total', 1);
});

it('shows relevant relation facets with counts, keeps selected zero-result values, and retains all form choices', function () {
    [$user, $org] = catalogOwner();
    $this->actingAs($user);
    $categories = collect(range(1, 50))->map(fn ($i) => Category::forceCreate(['organization_id' => $org->id, 'name' => 'Category '.$i]));
    [$one, $two, $empty] = [$categories[0], $categories[1], $categories[2]];
    $blue = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Blue tools', 'color' => '#0000ff']);
    $red = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Red tools', 'color' => '#ff0000']);
    $blue->categories()->syncWithPivotValues([$one->id], ['organization_id' => $org->id]);
    $red->categories()->syncWithPivotValues([$two->id], ['organization_id' => $org->id]);
    $base = '/brands/'.$org->id;
    $assertOptions = fn ($groups, array $ids) => collect(collect($groups)->firstWhere('key', 'category_id')['options'])->pluck('value')->filter()->sort()->values()->all() === collect($ids)->sort()->values()->all();
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('filterGroups', fn ($groups) => $assertOptions($groups, [$one->id, $two->id]))
        ->where('formSchemas.create.fields', fn ($fields) => count(collect($fields)->firstWhere('key', 'category_ids')['options']) === 50));
    $this->get($base.'?color_family=blue')->assertOk()->assertInertia(fn (Assert $page) => $page->where('filterGroups', fn ($groups) => $assertOptions($groups, [$one->id])));
    $this->get($base.'?category_id='.$one->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('filterGroups', fn ($groups) => $assertOptions($groups, [$one->id, $two->id])));
    $this->get($base.'?category_id='.$empty->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 0)->where('filterGroups', fn ($groups) => collect(collect($groups)->firstWhere('key', 'category_id')['options'])->firstWhere('value', $empty->id)['count'] === 0));
    $usedAttribute = CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Used attribute', 'code' => 'used', 'type' => 'text', 'icon' => 'tag']);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Unused attribute', 'code' => 'unused', 'type' => 'text', 'icon' => 'tag']);
    $one->customAttributes()->syncWithPivotValues([$usedAttribute->id], ['organization_id' => $org->id]);
    $tag = Tag::forceCreate(['organization_id' => $org->id, 'name' => 'Tag']);
    $tag->customAttributes()->syncWithPivotValues([$usedAttribute->id], ['organization_id' => $org->id]);
    foreach (['categories', 'tags'] as $kind) {
        $this->get('/'.$kind.'/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('filterGroups', fn ($groups) => collect(collect($groups)->firstWhere('key', 'custom_attribute_id')['options'])->pluck('value')->filter()->values()->all() === [$usedAttribute->id]));
    }
});

it('keeps catalog reads batched as rows grow and skips UI queries for the API', function () {
    [, $org] = catalogOwner();
    $category = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Tools']);
    $create = function (int $i) use ($org, $category): void {
        $brand = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Brand '.$i]);
        $brand->categories()->syncWithPivotValues([$category->id], ['organization_id' => $org->id]);
    };
    $directory = app(CatalogDirectory::class);
    $permissions = new PermissionSet(['brands.view', 'brands.edit', 'categories.view']);
    $measure = function (bool $api) use ($directory, $org, $permissions): array {
        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            $result = $directory->index(Request::create('/brands'), CatalogKind::Brands, $org, $permissions, $api);

            return [count(DB::getQueryLog()), $result];
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    };
    $create(1);
    [$baseline] = $measure(false);
    [$apiBaseline] = $measure(true);
    foreach (range(2, 8) as $i) {
        $create($i);
    }
    [$queries, $web] = $measure(false);
    [$apiQueries, $api] = $measure(true);
    expect($queries)->toBe($baseline)->toBeLessThanOrEqual(6)
        ->and($apiQueries)->toBe($apiBaseline)->toBe(2)
        ->and($web['records']->total())->toBe(8)
        ->and($web['records']->items()[0]['edit']['category_ids'])->toBe([$category->id])
        ->and($web['records']->items()[0]['stats'][0]['count'])->toBe(1)
        ->and($api['pagination']['total'])->toBe(8);
});

it('uses literal translated search consistently in records and contextual facets', function () {
    [$user, $org] = catalogOwner();
    [, $other] = catalogOwner();
    $category = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Matching']);
    $nonmatching = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Nonmatching']);
    $brand = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Literal', 'translations' => ['uk' => ['name' => '100%_тест']]]);
    $brand->categories()->syncWithPivotValues([$category->id], ['organization_id' => $org->id]);
    $wildcard = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Wildcard', 'translations' => ['uk' => ['name' => '100XXтест']]]);
    $wildcard->categories()->syncWithPivotValues([$nonmatching->id], ['organization_id' => $org->id]);
    Brand::forceCreate(['organization_id' => $other->id, 'name' => 'Foreign', 'translations' => ['uk' => ['name' => '100%_тест']]]);
    $query = '?search='.urlencode('%_тест');
    $this->actingAs($user)->get('/brands/'.$org->id.$query)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('records.total', 1)->where('records.data.0.id', $brand->id)
        ->where('filterGroups', fn ($groups) => collect(collect($groups)->firstWhere('key', 'category_id')['options'])->pluck('value')->filter()->values()->all() === [$category->id]));
    $this->withToken($user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken)
        ->getJson('http://api.skrynya.test/api/v1/organizations/'.$org->id.'/brands'.$query)
        ->assertOk()->assertJsonPath('pagination.total', 1)->assertJsonPath('data.0.id', $brand->id);
});

it('keeps color and parent facet counts contextual, including selected zero-result options', function () {
    [$user, $org] = catalogOwner();
    [, $outside] = catalogOwner();
    $root = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Root']);
    $otherRoot = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Other root']);
    Category::forceCreate(['organization_id' => $org->id, 'name' => 'Child', 'parent_id' => $root->id]);
    Category::forceCreate(['organization_id' => $outside->id, 'name' => 'Foreign root']);
    Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Blue', 'color' => '#0000ff']);
    Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Red', 'color' => '#ff0000']);
    Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Legacy color', 'color' => 'invalid']);
    Brand::forceCreate(['organization_id' => $outside->id, 'name' => 'Foreign blue', 'color' => '#0000ff']);
    $this->actingAs($user);
    $options = fn ($groups, string $key) => collect(collect($groups)->firstWhere('key', $key)['options'])->keyBy('value');
    $this->get('/brands/'.$org->id.'?search=Blue&color_family=red')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('records.total', 0)->where('filterGroups', function ($groups) use ($options) {
            $colors = $options($groups, 'color_family');

            return $colors['blue']['count'] === 1 && $colors['red']['count'] === 0 && $colors['blue']['color'] === '#2563eb';
        }));
    $this->get('/brands/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('filterGroups', fn ($groups) => $options($groups, 'color_family')->count() === 3));
    $this->get('/categories/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('filterGroups', function ($groups) use ($options, $root, $otherRoot) {
        $parents = $options($groups, 'parent');

        return $parents['root']['count'] === 2 && $parents[$root->id]['count'] === 1 && ! $parents->has($otherRoot->id);
    }));
    $this->get('/categories/'.$org->id.'?search=Child&parent='.$otherRoot->id)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('records.total', 0)->where('filterGroups', function ($groups) use ($options, $root, $otherRoot) {
            $parents = $options($groups, 'parent');

            return $parents[$root->id]['count'] === 1 && $parents[$otherRoot->id]['count'] === 0 && ! $parents->has('root');
        }));
});

it('projects catalog form fields from models and validates locale-first translation patches', function () {
    [$user, $org] = catalogOwner();
    $attribute = CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Material', 'code' => 'material', 'type' => 'text']);
    $tag = Tag::forceCreate(['organization_id' => $org->id, 'name' => 'Base', 'translations' => ['name' => ['uk' => 'Стара', 'en' => 'English'], 'uk' => ['name' => 'Нова']]]);
    $tag->customAttributes()->syncWithPivotValues([$attribute->id], ['organization_id' => $org->id]);
    $this->actingAs($user);
    $base = '/tags/'.$org->id;
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('records.data.0.editTranslations.uk.name', 'Нова')
        ->where('records.data.0.editTranslations.en.name', 'English')
        ->where('formSchemas.edit.fields', fn ($fields) => collect($fields)->pluck('key')->all() === ['name', 'custom_attribute_ids', 'color', 'icon']));
    $this->patchJson($base.'/'.$tag->id, ['translations' => ['fr' => ['name' => 'French']]])->assertUnprocessable()->assertJsonValidationErrors('translations');
    $this->patchJson($base.'/'.$tag->id, ['translations' => ['uk' => ['description' => 'Not a translatable field']]])->assertUnprocessable()->assertJsonValidationErrors('translations.uk');
    $this->patchJson($base.'/'.$tag->id, ['translations' => ['uk' => ['name' => ['invalid']]]])->assertUnprocessable()->assertJsonValidationErrors('translations.uk.name');
    expect($tag->fresh()->getTranslation('name', 'uk', useFallback: false))->toBe('Нова');
    $this->patch($base.'/'.$tag->id, ['translations' => ['uk' => ['name' => null]]])->assertSessionHasNoErrors();
    expect($tag->fresh()->getTranslation('name', 'uk', useFallback: false))->toBeNull()
        ->and($tag->fresh()->getTranslation('name', 'en', useFallback: false))->toBe('English');
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['tags.view', 'tags.edit', 'custom_attributes.view'])->pluck('id'));
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('formSchemas.edit.fields', fn ($fields) => collect($fields)->pluck('key')->all() === ['name', 'color', 'icon'])
        ->missing('records.data.0.edit.custom_attribute_ids')
        ->where('records.data.0.editTranslations.uk.name', null));
});

it('rejects invalid shortflake identifiers in catalog filters and relation arrays', function () {
    [$user, $org] = catalogOwner();
    $category = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Tools']);
    $this->actingAs($user);
    $invalid = Shortflake::MAX + 1;
    $this->getJson('/brands/'.$org->id.'?category_id='.$invalid)->assertUnprocessable()->assertJsonValidationErrors('category_id');
    $this->getJson('/categories/'.$org->id.'?parent='.$invalid)->assertUnprocessable()->assertJsonValidationErrors('parent');
    $this->postJson('/brands/'.$org->id, ['name' => 'Invalid', 'category_ids' => [$invalid]])->assertUnprocessable()->assertJsonValidationErrors('category_ids.0');
    $this->postJson('/brands/'.$org->id, ['name' => 'Boolean', 'category_ids' => [true]])->assertUnprocessable()->assertJsonValidationErrors('category_ids.0');
    $this->post('/brands/'.$org->id, ['name' => 'Valid', 'category_ids' => [(string) $category->id]])->assertSessionHasNoErrors();
    expect(Brand::where('name', 'Valid')->sole()->categories()->pluck('categories.id')->all())->toBe([$category->id]);
    $this->get('/categories/'.$org->id.'?parent=root')->assertOk();
});

it('sorts catalog names by the displayed fallback translation in web and API lists', function () {
    [$user, $org] = catalogOwner();
    $user->setExtraKey('locale', 'uk')->save();
    config(['app.fallback_locale' => 'en', 'translations.locale' => null, 'translations.fallback_locale' => null]);
    $first = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Zulu', 'translations' => ['name' => ['en' => 'Alpha']]]);
    $second = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Bravo', 'translations' => ['uk' => ['name' => 'Bravo']]]);
    $third = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Charlie']);
    $url = '/brands/'.$org->id;
    $this->actingAs($user)->get($url.'?sort=name-asc')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('records.data.0.id', $first->id)->where('records.data.0.name', 'Alpha')
        ->where('records.data.1.id', $second->id)->where('records.data.2.id', $third->id));
    $this->get($url.'?sort=name-desc')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('records.data.0.id', $third->id)->where('records.data.2.id', $first->id));
    $this->withToken($user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken)
        ->getJson('http://api.skrynya.test/api/v1/organizations/'.$org->id.'/brands?sort=name-asc')
        ->assertOk()->assertJsonPath('data.0.id', $first->id)->assertJsonPath('data.0.name', 'Alpha');
});

it('keeps relation filter existence and permissions scoped to the organization', function () {
    [$user, $org] = catalogOwner();
    [, $outside] = catalogOwner();
    $foreign = Category::forceCreate(['organization_id' => $outside->id, 'name' => 'Foreign']);
    $category = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Local']);
    $this->actingAs($user)->getJson('/brands/'.$org->id.'?category_id='.$foreign->id)->assertNotFound();
    $this->getJson('/categories/'.$org->id.'?parent='.$foreign->id)->assertNotFound();
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['brands.view'])->pluck('id'));
    $this->getJson('/brands/'.$org->id.'?category_id='.$category->id)->assertForbidden();
    $this->getJson('/brands/'.$org->id.'?category_presence=yes')->assertForbidden();
});

it('checks deep category ancestors in a single recursive query and rejects legacy cycles', function () {
    [, $org] = catalogOwner();
    [, $outside] = catalogOwner();
    $root = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Root']);
    $leaf = $root;
    foreach (range(1, 40) as $depth) {
        $leaf = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Level '.$depth, 'parent_id' => $leaf->id]);
    }
    $cycleA = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Cycle A']);
    $cycleB = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Cycle B', 'parent_id' => $cycleA->id]);
    $cycleA->parent()->associate($cycleB)->save();
    $foreign = Category::forceCreate(['organization_id' => $outside->id, 'name' => 'Foreign']);

    DB::transaction(function () use ($org, $root, $leaf, $cycleA, $cycleB, $foreign) {
        $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
        $new = (new Category)->organization()->associate($org);
        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            expect(CategoryHierarchy::parent($new, $org, $leaf->id)?->id)->toBe($leaf->id)
                ->and(DB::getQueryLog())->toHaveCount(1);
            DB::flushQueryLog();
            expect(fn () => CategoryHierarchy::parent($root, $org, $leaf->id))->toThrow(ValidationException::class)
                ->and(DB::getQueryLog())->toHaveCount(1);
            DB::flushQueryLog();
            expect(fn () => CategoryHierarchy::parent($new, $org, $cycleA->id))->toThrow(ValidationException::class)
                ->and(DB::getQueryLog())->toHaveCount(1);
            DB::flushQueryLog();
            expect(fn () => CategoryHierarchy::parent($new, $org, $foreign->id))->toThrow(ValidationException::class)
                ->and(DB::getQueryLog())->toHaveCount(1);
            DB::flushQueryLog();
            $options = collect(CategoryHierarchy::options($org))->pluck('value');
            expect($options)->toHaveCount(41)->toContain($leaf->id)->not->toContain($cycleA->id, $cycleB->id, $foreign->id)
                ->and(DB::getQueryLog())->toHaveCount(1);
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    });
});
