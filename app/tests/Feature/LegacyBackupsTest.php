<?php

use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Permission;
use App\Models\User;
use App\Onboarding\CatalogPresetWriter;
use App\Services\Backups\BackupArchives;
use App\Services\Backups\BackupFailure;
use App\Services\Backups\BackupReader;
use App\Services\Backups\BackupRestorer;
use App\Services\Backups\Legacy\LegacyArchive;
use App\Services\Backups\Legacy\LegacyBackupImporter;
use App\Services\Backups\Legacy\LegacyCatalogDeduplication;
use App\Services\Backups\Legacy\LegacyMedia;
use App\Services\Backups\Legacy\LegacyRemoteMedia;
use App\Services\CustomAttributes\AttributeOptions;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;
use Skrynya\Laravel\BackgroundTasks\Jobs\RunBackgroundTask;
use Skrynya\Laravel\BackgroundTasks\Models\TaskRun;
use Skrynya\Laravel\BackgroundTasks\Services\TaskRunner;
use Skrynya\Laravel\BackupRestore\Archive\ZipArchiveBuilder;
use Skrynya\Laravel\BackupRestore\Encryption\EncryptedZipArchive;
use Skrynya\Laravel\Onboarding\Services\ModelPresetRegistry;
use Skrynya\Laravel\Onboarding\Support\SelectedModelPreset;
use Skrynya\Laravel\Onboarding\Support\SetupContext;
use Skrynya\Laravel\Organizations\Models\Organization;

it('can import the supplied legacy archive in an explicitly isolated test database', function (): void {
    if (! getenv('LEGACY_TEST_ARCHIVE') || ! getenv('LEGACY_TEST_KEY')) {
        $this->markTestSkipped('Optional operator-supplied legacy fixture.');
    }
    Storage::fake('local');
    Storage::fake('backup_private');
    $actor = User::factory()->create();
    foreach (['backups.view', 'backups.restore', 'backups.create'] as $name) {
        $actor->globalPermissions()->attach(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }
    $organization = Organization::factory()->create();
    $actor->organizations()->attach($organization);
    $zip = new ZipArchive;
    expect($zip->open(getenv('LEGACY_TEST_ARCHIVE'), ZipArchive::RDONLY))->toBeTrue();
    $zip->setPassword(getenv('LEGACY_TEST_KEY'));
    try {
        $manifest = app(BackupReader::class)->preflight($zip);
        expect($manifest->version)->toBe('3.1.0');
        try {
            // Verify mapping separately so query failures are easy to locate without logging private rows.
            DB::transaction(fn () => app(LegacyBackupImporter::class)->import($zip, $manifest, $organization->id, true, app(LegacyMedia::class)));
        } catch (Throwable $error) {
            $frame = collect($error->getTrace())->first(fn ($f) => str_contains($f['file'] ?? '', '/Legacy/'));
            $details = '';
            if ($error instanceof QueryException && preg_match('/(?:column|relation|constraint) "[a-z0-9_]+"(?: of relation "[a-z0-9_]+")?/i', (string) ($error->errorInfo[2] ?? ''), $match)) {
                $details = ' ('.$match[0].')';
            }
            $this->fail('Legacy import failed: '.$error::class.' code '.$error->getCode().' at '.basename($frame['file'] ?? $error->getFile()).':'.($frame['line'] ?? $error->getLine()).$details);
        }
        foreach ([...LegacyArchive::ENTITIES, ...LegacyArchive::PIVOTS] as $table) {
            if (LegacyCatalogDeduplication::key($table) !== null || in_array($table, ['brand_category', 'category_custom_attribute', 'tag_custom_attribute', 'item_type_custom_attribute', 'item_category_pivot', 'item_tag_pivot'], true)) {
                expect(DB::table($table)->count())->toBeLessThanOrEqual($manifest->stats[$table] ?? 0);
            } else {
                expect(DB::table($table)->count())->toBe($manifest->stats[$table] ?? 0);
            }
        }
        foreach (DB::table('directory_photos')->whereNotNull('ciphertext')->cursor() as $photo) {
            $kind = $photo->person_id !== null ? 'person' : 'vehicle';
            $target = $photo->person_id ?? $photo->vehicle_id;
            $decoded = Crypt::decryptString($photo->ciphertext);
            expect(str_starts_with($decoded, "skrynya-directory-photo-v1\0".$kind."\0".$target."\0"))->toBeTrue();
        }
        expect(DB::table('items')->count())->toBe(115)->and(DB::table('serial_numbers')->count())->toBe(19)
            ->and(DB::table('containers')->count())->toBe(16)->and(DB::table('directory_photos')->whereNotNull('ciphertext')->count())->toBe(3)
            ->and(DB::table('layout_positions')->whereNotNull('x')->count())->toBe(1)->and(DB::table('users')->count())->toBe(1);
    } finally {
        $zip->close();
    }
});

it('imports the supplied legacy archive through the verified background restore workflow', function (): void {
    if (! getenv('LEGACY_TEST_ARCHIVE') || ! getenv('LEGACY_TEST_KEY')) {
        $this->markTestSkipped('Optional operator-supplied legacy fixture.');
    }
    Storage::fake('local');
    Storage::fake('backup_private');
    $actor = User::factory()->create(['password' => Hash::make('restore-password')]);
    foreach (['backups.view', 'backups.restore', 'backups.create'] as $name) {
        $actor->globalPermissions()->attach(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }
    $existing = Organization::factory()->create();
    $actor->organizations()->attach($existing);
    // The real-world destination was initialized with the shipped onboarding dictionaries.
    $registry = app(ModelPresetRegistry::class);
    $context = new SetupContext(DB::connection());
    $context->put('user_id', $actor->id);
    $context->put('organization_id', $existing->id);
    foreach (['catalog', 'storage_catalog', 'item_catalog'] as $step) {
        foreach ($registry->forKey($step) as $preset) {
            app(CatalogPresetWriter::class)->apply(
                new SelectedModelPreset($preset, array_values($preset->catalog()->all($preset->group))),
                $context,
            );
        }
    }
    $this->actingAs($actor);
    Bus::fake([RunBackgroundTask::class]);
    $file = UploadedFile::fake()->createWithContent('legacy.zip', file_get_contents(getenv('LEGACY_TEST_ARCHIVE')));
    $preview = $this->post('/backups/inspect', ['file' => $file, 'encryption_key' => getenv('LEGACY_TEST_KEY')], ['Accept' => 'application/json'])->assertOk()
        ->assertJsonPath('preview.legacy', true)->assertJsonPath('preview.version', '3.1.0')->assertJsonPath('preview.private_photos', 3)->assertJsonPath('preview.legacy_organization', $existing->name);
    $this->post('/backups/restore', ['token' => $preview->json('token'), 'password' => 'restore-password', 'confirm' => true, 'restore_media' => true, 'encryption_key' => getenv('LEGACY_TEST_KEY'), 'remote_media_origin' => getenv('LEGACY_TEST_REMOTE') ? $preview->json('preview.remote_media_origins.0') : null])->assertRedirect('/backups');
    $task = TaskRun::query()->where('task_key', 'backups.restore')->sole();
    app(TaskRunner::class)->run($task->id);
    $task->refresh();
    expect($task->status->value)->toBe('completed')->and($task->parameters)->toBe([])
        ->and(DB::table('items')->count())->toBe(115)->and(DB::table('organizations')->count())->toBe(1)
        ->and(DB::table('users')->count())->toBe(1)->and($existing->fresh())->not->toBeNull()
        ->and($task->result['private_photos'])->toBe(3)->and($task->result['media_unavailable'])->toBeGreaterThan(0)
        ->and(app(BackupArchives::class)->list())->toHaveCount(1)
        ->and($task->result['reused_references'])->toBeGreaterThan(15)
        ->and(CustomAttribute::query()->where('code', 'like', '%-import-%')->count())->toBe(0)
        ->and(CustomAttribute::query()->where('code', 'color')->sole()->option_colors)->not->toBeEmpty();
    if (getenv('LEGACY_TEST_REMOTE')) {
        expect(DB::table('items')->whereNotNull('image')->count())->toBe(115);
        foreach (DB::table('items')->whereNotNull('image')->pluck('image') as $path) {
            expect(Storage::disk('local')->exists($path))->toBeTrue();
        }
    }
});

/** Synthetic archives contain no real account or inventory data. */
function legacyFixture(array $tables, array $media = [], ?string $privatePhotoEnvelope = null): string
{
    $payloads = [];
    $stats = [];
    $checksums = [];
    foreach ($tables as $table => $rows) {
        $payloads['data/'.$table.'.json'] = json_encode($rows, JSON_THROW_ON_ERROR);
        $stats[$table] = count($rows);
    }
    foreach ($media as $path => $bytes) {
        $payloads['media/'.$path] = $bytes;
    }
    if ($privatePhotoEnvelope !== null) {
        $payloads[LegacyArchive::PHOTO_MEMBER] = $privatePhotoEnvelope;
        $stats['directory_photos_included'] = 1;
        $stats['directory_photos_omitted'] = 0;
    }
    $stats['media_files_count'] = count($media);
    $stats['media_total_bytes'] = array_sum(array_map('strlen', $media));
    foreach ($payloads as $member => $bytes) {
        $checksums[$member] = hash('sha256', $bytes);
    }
    $payloads['manifest.json'] = json_encode([
        'version' => $privatePhotoEnvelope === null ? '1.0.0' : '3.1.0', 'app_version' => '2026.12.1', 'created_at' => '2026-12-19T18:00:05Z',
        'includes_media' => $media !== [], 'is_encrypted' => true, 'stats' => $stats, 'checksums' => $checksums,
    ], JSON_THROW_ON_ERROR);
    $builder = app(ZipArchiveBuilder::class);

    return (new EncryptedZipArchive($builder, 'legacy-fixture-password'))->build(app(BackupArchives::class)->staging(), function (ZipArchive $zip) use ($payloads) {
        foreach ($payloads as $member => $bytes) {
            $zip->addFromString($member, $bytes);
        }
    });
}

it('migrates owned legacy records additively, remaps relations, preserves accounts and protects cross-owner edges', function (): void {
    Storage::fake('local');
    Storage::fake('backup_private');
    $actor = User::factory()->create();
    foreach (['backups.view', 'backups.restore'] as $name) {
        $actor->globalPermissions()->attach(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }
    $originalOrg = Organization::factory()->create();
    $actor->organizations()->attach($originalOrg);
    $tables = [
        'users' => [['id' => 1, 'full_name' => 'Fixture owner'], ['id' => 2, 'full_name' => 'Another owner']],
        'categories' => [['id' => 10, 'owner_id' => 1, 'name' => 'Root', 'icon' => 'folder'], ['id' => 11, 'owner_id' => 1, 'name' => 'Child', 'icon' => 'folder', 'parent_id' => 10]],
        'items' => [['id' => 20, 'owner_id' => 1, 'name' => 'Imported item', 'total_quantity' => '1', 'extra' => ['example' => 'value'], 'image' => 'external/image.png']],
        'item_category_pivot' => [['id' => 40, 'item_id' => 20, 'category_id' => 11]],
    ];
    $png = imagecreatetruecolor(2, 2);
    ob_start();
    imagepng($png);
    $bytes = ob_get_clean();
    $file = legacyFixture($tables, ['external/image.png' => $bytes]);
    try {
        $result = app(BackupRestorer::class)->restore($file, 'legacy-fixture-password', $actor->id, true, $originalOrg->id);
        $item = DB::table('items')->where('name', 'Imported item')->sole();
        $child = DB::table('categories')->where('name', 'Child')->sole();
        $root = DB::table('categories')->where('name', 'Root')->sole();
        expect($result['organization_ids'])->toHaveCount(1)
            ->and($child->parent_id)->toBe($root->id)
            ->and(DB::table('item_category_pivot')->where('item_id', $item->id)->value('category_id'))->toBe($child->id)
            ->and($item->organization_id)->toBe($originalOrg->id)
            ->and(Storage::disk('local')->exists($item->image))->toBeTrue()
            ->and(DB::table('users')->count())->toBe(1)
            ->and($originalOrg->fresh())->not->toBeNull();
        // A foreign owner's category cannot leak into the imported source organization's graph.
        $tables['categories'][1]['owner_id'] = 2;
        $bad = legacyFixture($tables);
        try {
            expect(fn () => app(BackupRestorer::class)->restore($bad, 'legacy-fixture-password', $actor->id, false, $originalOrg->id))->toThrow(BackupFailure::class);
            expect(DB::table('items')->count())->toBe(1)->and(DB::table('organizations')->count())->toBe(1);
        } finally {
            File::deleteDirectory(dirname($bad));
        }
    } finally {
        File::deleteDirectory(dirname($file));
    }
});

it('binds legacy import to the selected organization and copies approved external images into private storage', function (): void {
    Storage::fake('local');
    Storage::fake('backup_private');
    $actor = User::factory()->create(['password' => Hash::make('restore-password')]);
    foreach (['backups.view', 'backups.restore'] as $name) {
        $actor->globalPermissions()->attach(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }
    $other = Organization::factory()->create();
    $target = Organization::factory()->create();
    $actor->organizations()->attach([$other->id, $target->id]);
    $source = 'https://garage.example.com';
    $url = $source.'/items/example.png';
    $png = imagecreatetruecolor(2, 2);
    ob_start();
    imagepng($png);
    $bytes = ob_get_clean();
    $this->mock(LegacyRemoteMedia::class, fn ($mock) => $mock->shouldReceive('fetch')->once()->with($url, $source)->andReturn($bytes));
    $file = legacyFixture([
        'users' => [['id' => 1, 'full_name' => 'Fixture owner']],
        'items' => [['id' => 20, 'owner_id' => 1, 'name' => 'Remote image', 'total_quantity' => '1', 'image' => $url]],
    ]);
    try {
        $this->actingAs($actor)->withSession(['workspace.organization_id' => $target->id]);
        Bus::fake([RunBackgroundTask::class]);
        $preview = $this->post('/backups/inspect', ['file' => UploadedFile::fake()->createWithContent('legacy.zip', file_get_contents($file)), 'encryption_key' => 'legacy-fixture-password'], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('preview.legacy_organization', $target->name)->assertJsonPath('preview.remote_media_origins.0', $source);
        $parameters = ['token' => $preview->json('token'), 'password' => 'restore-password', 'confirm' => true, 'restore_media' => true, 'encryption_key' => 'legacy-fixture-password', 'remote_media_origin' => $source];
        $this->withSession(['workspace.organization_id' => $other->id])->post('/backups/restore', $parameters)->assertSessionHasErrors('token');
        $this->withSession(['workspace.organization_id' => $target->id])->post('/backups/restore', [...$parameters, 'remote_media_origin' => 'https://unapproved.example.com'])->assertSessionHasErrors('remote_media_origin');
        $this->post('/backups/restore', $parameters)->assertRedirect('/backups');
        $task = TaskRun::query()->where('task_key', 'backups.restore')->sole();
        app(TaskRunner::class)->run($task->id);
        $task->refresh();
        expect($task->status->value)->toBe('completed');
        $item = DB::table('items')->where('name', 'Remote image')->sole();
        expect($item->organization_id)->toBe($target->id)->and(DB::table('organizations')->count())->toBe(2)
            ->and(Storage::disk('local')->exists($item->image))->toBeTrue()
            ->and(getimagesizefromstring(Storage::disk('local')->get($item->image))[2])->toBe(IMAGETYPE_WEBP)
            ->and($task->result['media_unavailable'])->toBe(0);
    } finally {
        File::deleteDirectory(dirname($file));
    }
});

it('rejects unsafe remote media URLs', function (): void {
    foreach (['http://garage.example.com/items/a.png', 'https://127.0.0.1/items/a.png', 'https://user:pass@garage.example.com/items/a.png', 'https://garage.example.com:8443/items/a.png', 'https://garage.example.com/items/a.png?token=secret', 'file:///etc/passwd'] as $url) {
        expect(LegacyRemoteMedia::origin($url))->toBeNull();
    }
    expect(LegacyRemoteMedia::origin('https://garage.example.com/items/a.png'))->toBe('https://garage.example.com');
});

it('preserves existing organization records and remaps conflicting attribute codes', function (): void {
    Storage::fake('local');
    Storage::fake('backup_private');
    $actor = User::factory()->create();
    foreach (['backups.view', 'backups.restore'] as $name) {
        $actor->globalPermissions()->attach(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }
    $organization = Organization::factory()->create();
    $actor->organizations()->attach($organization);
    $existing = new CustomAttribute(['name' => 'Existing Color', 'code' => 'color', 'type' => 'number']);
    $existing->organization()->associate($organization);
    $existing->save();
    $file = legacyFixture([
        'users' => [['id' => 1, 'name' => 'Fixture owner']],
        'custom_attributes' => [['id' => 10, 'owner_id' => 1, 'name' => 'Imported Color', 'code' => 'color', 'type' => 'text']],
        'items' => [['id' => 20, 'owner_id' => 1, 'name' => 'Imported item', 'total_quantity' => '1', 'extra' => ['color' => 'Blue']]],
    ]);
    try {
        app(BackupRestorer::class)->restore($file, 'legacy-fixture-password', $actor->id, false, $organization->id);
        $imported = DB::table('custom_attributes')->where('name', 'Imported Color')->sole();
        $item = DB::table('items')->where('name', 'Imported item')->sole();
        expect($existing->fresh()->code)->toBe('color')->and($imported->code)->not->toBe('color')
            ->and(json_decode($item->extra, true)[$imported->code])->toBe('Blue')
            ->and(DB::table('organizations')->count())->toBe(1);
    } finally {
        File::deleteDirectory(dirname($file));
    }
});

it('reuses compatible catalogs, unions attribute options and preserves legacy decorations and relationships', function (): void {
    Storage::fake('local');
    Storage::fake('backup_private');
    $actor = User::factory()->create();
    foreach (['backups.view', 'backups.restore'] as $name) {
        $actor->globalPermissions()->attach(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }
    $organization = Organization::factory()->create();
    $actor->organizations()->attach($organization);
    $attribute = new CustomAttribute(['name' => 'Color', 'code' => 'color', 'type' => 'select', 'options' => ['Red'], 'translations' => ['uk' => ['options' => ['Red' => 'Червоний']]]]);
    $attribute->organization()->associate($organization);
    $attribute->save();
    $brand = new Brand(['name' => 'Fixture Brand']);
    $brand->organization()->associate($organization);
    $brand->save();
    $root = new Category(['name' => 'Root', 'icon' => 'folder']);
    $root->organization()->associate($organization);
    $root->save();
    $child = new Category(['name' => 'Child', 'icon' => 'folder', 'parent_id' => $root->id]);
    $child->organization()->associate($organization);
    $child->save();
    $file = legacyFixture([
        'users' => [['id' => 1, 'name' => 'Fixture owner']],
        'brands' => [['id' => 1, 'owner_id' => 1, 'name' => 'Fixture Brand']],
        'categories' => [['id' => 3, 'owner_id' => 1, 'name' => 'Child', 'icon' => 'folder', 'parent_id' => 2], ['id' => 2, 'owner_id' => 1, 'name' => 'Root', 'icon' => 'folder']],
        'custom_attributes' => [['id' => 10, 'owner_id' => 1, 'name' => 'Legacy Color', 'code' => 'color', 'type' => 'select', 'options' => ['Red', 'Blue'], 'translations' => ['options' => ['uk' => ['Red' => 'Інша назва', 'Blue' => 'Синій']], 'option_icons' => ['Blue' => 'palette'], 'option_colors' => ['Blue' => '#0000ff']]]],
        'category_custom_attribute' => [['id' => 11, 'category_id' => 3, 'custom_attribute_id' => 10]],
        'items' => [['id' => 20, 'owner_id' => 1, 'name' => 'Imported item', 'brand_id' => 1, 'total_quantity' => '1', 'extra' => ['color' => 'Blue']]],
        'item_category_pivot' => [['id' => 21, 'category_id' => 3, 'item_id' => 20], ['id' => 22, 'category_id' => 3, 'item_id' => 20]],
    ]);
    try {
        $result = app(BackupRestorer::class)->restore($file, 'legacy-fixture-password', $actor->id, false, $organization->id);
        $item = DB::table('items')->where('name', 'Imported item')->sole();
        $attribute->refresh();
        expect($result['reused_references'])->toBe(4)
            ->and(CustomAttribute::count())->toBe(1)
            ->and($attribute->options)->toBe(['Red', 'Blue'])
            ->and($attribute->option_icons)->toBe(['Blue' => 'palette'])
            ->and($attribute->option_colors)->toBe(['Blue' => '#0000ff'])
            ->and($attribute->getTranslation('options', 'uk'))->toBe(['Red' => 'Червоний', 'Blue' => 'Синій'])
            ->and($attribute->isGlobal())->toBeTrue()
            ->and($item->brand_id)->toBe($brand->id)
            ->and(DB::table('item_category_pivot')->where('item_id', $item->id)->pluck('category_id')->all())->toBe([$child->id])
            ->and(json_decode($item->extra, true)['color'])->toBe('Blue')
            ->and(DB::table('categories')->count())->toBe(2);
    } finally {
        File::deleteDirectory(dirname($file));
    }
});

it('shows old option decorations on previously imported definitions without rewriting the database', function (): void {
    $attribute = new CustomAttribute(['name' => 'Color', 'code' => 'color', 'type' => 'select', 'options' => ['Blue'], 'translations' => ['option_icons' => ['Blue' => 'palette'], 'option_colors' => ['Blue' => '#0000ff']]]);
    $rows = app(AttributeOptions::class)->rows($attribute);
    expect($rows[0]['icon'])->toBe('palette')->and($rows[0]['color'])->toBe('#0000ff');
    app(AttributeOptions::class)->replace($attribute, [['value' => 'Blue', 'icon' => null, 'color' => null]]);
    $rows = app(AttributeOptions::class)->rows($attribute);
    expect($rows[0]['icon'])->toBeNull()->and($rows[0]['color'])->toBeNull();
});

it('requires a stateless explicit organization when inspecting or restoring a legacy archive through the mobile API', function (): void {
    Storage::fake('local');
    Storage::fake('backup_private');
    $actor = User::factory()->create(['password' => Hash::make('mobile-password')]);
    foreach (['backups.view', 'backups.restore'] as $name) {
        $actor->globalPermissions()->attach(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }
    $target = Organization::factory()->create();
    $other = Organization::factory()->create();
    $foreign = Organization::factory()->create();
    $actor->organizations()->attach([$target->id, $other->id]);
    $file = legacyFixture(['users' => [['id' => 1, 'name' => 'Fixture owner']], 'items' => []]);
    try {
        $this->withToken($actor->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
        Bus::fake([RunBackgroundTask::class]);
        $base = 'http://api.skrynya.test/api/v1/backups';
        $upload = fn (array $extra) => $this->post($base.'/inspect', [
            'file' => UploadedFile::fake()->createWithContent('legacy.zip', file_get_contents($file)),
            'encryption_key' => 'legacy-fixture-password',
            ...$extra,
        ], ['Accept' => 'application/json']);
        $upload([])->assertUnprocessable()->assertJsonValidationErrors('file');
        $upload(['organization_id' => $foreign->id])->assertNotFound();
        $preview = $upload(['organization_id' => $target->id])->assertOk()
            ->assertJsonPath('data.preview.legacy', true)
            ->assertJsonPath('data.preview.legacy_organization', $target->name);
        $this->travel(61)->seconds();
        $data = ['token' => $preview->json('data.token'), 'password' => 'mobile-password', 'confirm' => true, 'restore_media' => false, 'encryption_key' => 'legacy-fixture-password'];
        $this->postJson($base.'/restore', [...$data, 'organization_id' => $other->id])->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->postJson($base.'/restore', [...$data, 'organization_id' => $target->id])->assertAccepted()->assertJsonPath('data.key', 'backups.restore');
        expect(TaskRun::query()->where('task_key', 'backups.restore')->sole()->parameters['organization_id'])->toBe($target->id);
        $this->travelBack();
    } finally {
        File::deleteDirectory(dirname($file));
    }
});

it('defers nested containers and virtual recipes, preserves owned layout and rolls back invalid source relationships', function (): void {
    Storage::fake('local');
    Storage::fake('backup_private');
    $actor = User::factory()->create();
    foreach (['backups.view', 'backups.restore'] as $name) {
        $actor->globalPermissions()->attach(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }
    $org = Organization::factory()->create();
    $actor->organizations()->attach($org);
    $tables = [
        'users' => [['id' => 1, 'name' => 'Owner'], ['id' => 2, 'name' => 'Other']],
        'locations' => [['id' => 10, 'owner_id' => 1, 'name' => 'Workshop', 'code' => 'workshop', 'type' => 'internal', 'icon' => 'map-pin']],
        'equipments' => [['id' => 11, 'owner_id' => 1, 'friendly_name' => 'Cabinet', 'code' => 'cabinet', 'type' => 'cabinet', 'parent_type' => 'location', 'parent_id' => 10]],
        'containers' => [
            ['id' => 13, 'owner_id' => 1, 'friendly_name' => 'Child', 'code' => 'child', 'parent_type' => 'container', 'parent_id' => 12],
            ['id' => 12, 'owner_id' => 1, 'friendly_name' => 'Parent', 'code' => 'parent', 'parent_type' => 'equipment', 'parent_id' => 11],
        ],
        'persons' => [['id' => 14, 'owner_id' => 1, 'first_name' => 'Test', 'last_name' => 'Person']],
        'items' => [
            ['id' => 20, 'owner_id' => 1, 'name' => 'Bundle', 'total_quantity' => '0', 'extra' => ['bundle_items' => [['item_id' => 21, 'quantity' => '2']]]],
            ['id' => 21, 'owner_id' => 1, 'name' => 'Component', 'total_quantity' => '8'],
        ],
        'container_person_ownerships' => [['id' => 30, 'owner_id' => 1, 'container_id' => 12, 'person_id' => 14]],
        'layout_positions' => [['id' => 31, 'owner_id' => 1, 'object_type' => 'container', 'object_id' => 12, 'surface_type' => 'equipment', 'surface_id' => 11, 'x' => 50, 'z' => 60, 'yaw' => 90, 'yMm' => 20, 'pitch' => 180]],
    ];

    $wrongOwner = $tables;
    $wrongOwner['container_person_ownerships'][0]['owner_id'] = 2;
    $wrongSurface = $tables;
    $wrongSurface['layout_positions'][0]['object_id'] = 13;
    foreach ([$wrongOwner, $wrongSurface] as $invalid) {
        $file = legacyFixture($invalid);
        try {
            expect(fn () => app(BackupRestorer::class)->restore($file, 'legacy-fixture-password', $actor->id, false, $org->id))->toThrow(BackupFailure::class);
            foreach (['items', 'containers', 'item_bundle_components', 'container_person_ownerships', 'layout_positions', 'equipments', 'persons', 'locations'] as $table) {
                expect(DB::table($table)->count())->toBe(0);
            }
        } finally {
            File::deleteDirectory(dirname($file));
        }
    }

    $file = legacyFixture($tables);
    try {
        app(BackupRestorer::class)->restore($file, 'legacy-fixture-password', $actor->id, false, $org->id);
        $parent = DB::table('containers')->where('code', 'parent')->sole();
        $child = DB::table('containers')->where('code', 'child')->sole();
        $bundle = DB::table('items')->where('name', 'Bundle')->sole();
        $component = DB::table('items')->where('name', 'Component')->sole();
        $person = DB::table('persons')->sole();
        $equipment = DB::table('equipments')->sole();
        expect($child->parent_container_id)->toBe($parent->id)
            ->and($parent->parent_id)->toBe($equipment->id)
            ->and($bundle->bundle_mode)->toBe('virtual')
            ->and(json_decode($bundle->extra, true))->not->toHaveKey('bundle_items');
        $link = DB::table('item_bundle_components')->sole();
        expect($link->bundle_item_id)->toBe($bundle->id)
            ->and($link->component_item_id)->toBe($component->id)
            ->and((float) $link->quantity)->toBe(2.0);
        $ownership = DB::table('container_person_ownerships')->sole();
        expect($ownership->container_id)->toBe($parent->id)
            ->and($ownership->person_id)->toBe($person->id);
        $layout = DB::table('layout_positions')->sole();
        expect($layout->container_id)->toBe($parent->id)
            ->and($layout->organization_id)->toBe($org->id)
            ->and($layout->x)->toBe(50)
            ->and($layout->z)->toBe(60)
            ->and($layout->yaw)->toBe(90)
            ->and($layout->y_mm)->toBe(20)
            ->and($layout->pitch)->toBe(180);
    } finally {
        File::deleteDirectory(dirname($file));
    }
});

it('decodes private legacy photos for validation but preserves the exact encrypted JPEG under its new ID', function (): void {
    Storage::fake('local');
    Storage::fake('backup_private');
    $actor = User::factory()->create();
    foreach (['backups.view', 'backups.restore'] as $name) {
        $actor->globalPermissions()->attach(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }
    $org = Organization::factory()->create();
    $actor->organizations()->attach($org);
    $jpeg = ImageManager::usingDriver(Driver::class)
        ->createImage(30, 20)->encode(new JpegEncoder)->toString();
    $envelope = "SKRYDPH\x01".pack('Cn', 1, 1).pack('Ca19', 1, sprintf('%019d', 14))
        .pack('nnN', 30, 20, strlen($jpeg)).hash('sha256', $jpeg, true).$jpeg;
    $file = legacyFixture([
        'users' => [['id' => 1, 'name' => 'Owner']],
        'persons' => [['id' => 14, 'owner_id' => 1, 'first_name' => 'Test', 'last_name' => 'Person']],
        'items' => [],
    ], [], $envelope);
    try {
        $result = app(BackupRestorer::class)->restore($file, 'legacy-fixture-password', $actor->id, true, $org->id);
        $person = DB::table('persons')->sole();
        $photo = DB::table('directory_photos')->sole();
        expect($result['private_photos'])->toBe(1)
            ->and($photo->person_id)->toBe($person->id)
            ->and($photo->organization_id)->toBe($org->id)
            ->and(Crypt::decryptString($photo->ciphertext))->toBe("skrynya-directory-photo-v1\0person\0".$person->id."\0".$jpeg);
    } finally {
        File::deleteDirectory(dirname($file));
    }
});
