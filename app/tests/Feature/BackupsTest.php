<?php

use App\Models\Items\Item;
use App\Models\Permission;
use App\Models\Storage\Container;
use App\Models\User;
use App\Services\Backups\BackupArchives;
use App\Services\Backups\BackupExporter;
use App\Services\Backups\BackupFailure;
use App\Services\Backups\BackupReader;
use App\Services\Backups\BackupRestorer;
use App\Services\Backups\BackupSchema;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\BackgroundTasks\Enums\TaskStatus;
use Skrynya\Laravel\BackgroundTasks\Jobs\RunBackgroundTask;
use Skrynya\Laravel\BackgroundTasks\Models\TaskRun;
use Skrynya\Laravel\BackgroundTasks\Services\TaskRunner;
use Skrynya\Laravel\BackupRestore\Archive\ZipArchiveBuilder;
use Skrynya\Laravel\BackupRestore\Encryption\EncryptedZipArchive;
use Skrynya\Laravel\Organizations\Models\Organization;
use Tests\Support\ApiContractShape;

beforeEach(function (): void {
    Storage::fake('backup_private');
    Storage::fake('local');
    config(['backup_import.archive.encryption_key' => 'test-passphrase-only']);
});

function backupTestActor(): User
{
    $user = User::factory()->create(['password' => Hash::make('current-password')]);
    foreach (['backups.view', 'backups.create', 'backups.restore', 'backups.delete'] as $name) {
        $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }

    return $user;
}

it('protects backup access and creates verifiable encrypted archives', function (): void {
    $this->actingAs(User::factory()->create())->get('/backups')->assertForbidden();
    $actor = backupTestActor();
    $this->actingAs($actor)->get('/backups')->assertOk()->assertInertia(fn (Assert $page) => $page->component('backups/Index')->has('archives', 0)->where('hasEncryptionKey', true));
    $archive = app(BackupExporter::class)->create('Test backup', 'test note', false, actor: $actor->id);
    $archives = app(BackupArchives::class);
    expect($archives->list())->toHaveCount(1);
    $this->postJson('/backups/inspect', ['filename' => $archive['name'], 'encryption_key' => 'incorrect-passphrase'])->assertUnprocessable();
    $token = $this->postJson('/backups/inspect', ['filename' => $archive['name']])->assertOk()->assertJsonPath('preview.version', '4.0.0')->assertJsonPath('preview.note', 'test note')->json('token');
    $this->postJson('/backups/restore', ['token' => $token, 'password' => 'wrong', 'confirm' => true, 'restore_media' => false])->assertUnprocessable()->assertJsonValidationErrors('password');
    $this->get('/backups/'.$archive['name'].'/download')->assertOk();
    $this->delete('/backups/'.$archive['name'])->assertRedirect('/backups');
    expect($archives->list())->toBe([]);
});

it('restores only in an isolated database and preserves the restoring account password', function (): void {
    $actor = backupTestActor();
    $actor->forceFill(['remember_token' => 'pre-restore-token'])->save();
    $archive = app(BackupExporter::class)->create('before change', null, false, actor: $actor->id);
    DB::table('users')->where('id', $actor->id)->update(['name' => 'Changed name', 'password' => Hash::make('new-password')]);
    $result = app(BackupRestorer::class)->restore(app(BackupArchives::class)->path($archive['name']), null, $actor->id, false);
    $restored = $actor->fresh();
    expect($restored->name)->toBe($actor->name)
        ->and(Hash::check('new-password', $restored->password))->toBeTrue()
        ->and($restored->remember_token)->toBeNull()
        ->and(DB::table('backup_restore_state')->where('id', 1)->value('epoch'))->not->toBeNull()
        ->and(app(BackupArchives::class)->list())->toHaveCount(2)
        ->and($result['snapshot'])->not->toBe($archive['name']);
});

it('limits backup execution to dedicated routes and runs the queued encrypted workflow', function (): void {
    $actor = backupTestActor();
    $this->actingAs($actor);
    Bus::fake([RunBackgroundTask::class]);
    $this->postJson('/background-tasks/data/tasks/backups.restore/runs')->assertNotFound();
    $this->post('/backups', ['include_media' => false, 'encryption_key' => 'test-explicit-encryption-key'])->assertRedirect('/backups');
    $run = TaskRun::query()->where('task_key', 'backups.create')->sole();
    app(TaskRunner::class)->run($run->id);
    $run->refresh();
    expect($run->status->value)->toBe('completed')->and($run->parameters)->toBe([]);
    $name = $run->result['name'];
    $token = $this->postJson('/backups/inspect', ['filename' => $name, 'encryption_key' => 'test-explicit-encryption-key'])->assertOk()->json('token');
    $this->post('/backups/restore', ['token' => $token, 'password' => 'current-password', 'confirm' => true, 'restore_media' => false, 'encryption_key' => 'test-explicit-encryption-key'])->assertRedirect('/backups');
    $restore = TaskRun::query()->where('task_key', 'backups.restore')->sole();
    app(TaskRunner::class)->run($restore->id);
    expect($restore->fresh()->status->value)->toBe('completed')->and($restore->fresh()->parameters)->toBe([]);
});

it('binds the restore token to the inspecting account and consumes it only once', function (): void {
    $actor = backupTestActor();
    $other = backupTestActor();
    Bus::fake([RunBackgroundTask::class]);
    $archive = app(BackupExporter::class)->create('token test', null, false, actor: $actor->id);
    $token = $this->actingAs($actor)->postJson('/backups/inspect', ['filename' => $archive['name']])
        ->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json('token');
    $data = ['token' => $token, 'password' => 'current-password', 'confirm' => true, 'restore_media' => false];
    $this->actingAs($other)->postJson('/backups/restore', $data)->assertUnprocessable()->assertJsonValidationErrors('token');
    expect(TaskRun::query()->where('task_key', 'backups.restore')->count())->toBe(0);
    $this->actingAs($actor)->post('/backups/restore', $data)->assertRedirect('/backups');
    $this->postJson('/backups/restore', $data)->assertUnprocessable()->assertJsonValidationErrors('token');
    expect(TaskRun::query()->where('task_key', 'backups.restore')->count())->toBe(1);
});

it('rejects expired or changed archives and releases a token after a task conflict', function (): void {
    $actor = backupTestActor();
    $this->actingAs($actor);
    Bus::fake([RunBackgroundTask::class]);
    $archive = app(BackupExporter::class)->create('token test', null, false, actor: $actor->id);
    $inspect = fn () => $this->postJson('/backups/inspect', ['filename' => $archive['name']])->assertOk()->json('token');
    $data = fn (string $token) => ['token' => $token, 'password' => 'current-password', 'confirm' => true, 'restore_media' => false];
    $expired = $inspect();
    $this->travel(31)->minutes();
    $this->postJson('/backups/restore', $data($expired))->assertUnprocessable()->assertJsonValidationErrors('token');
    $first = $inspect();
    $second = $inspect();
    $this->post('/backups/restore', $data($first))->assertRedirect('/backups');
    $this->postJson('/backups/restore', $data($second))->assertUnprocessable()->assertJsonValidationErrors('operation');
    TaskRun::query()->where('task_key', 'backups.restore')->sole()->forceFill([
        'status' => TaskStatus::Completed,
        'active_key' => null,
    ])->saveQuietly();
    $this->travel(61)->seconds(); // Respect the shared request throttle.
    $this->post('/backups/restore', $data($second))->assertRedirect('/backups');
    $changed = $inspect();
    $archives = app(BackupArchives::class);
    $archives->disk()->append($archives->key($archive['name']), 'changed');
    $this->postJson('/backups/restore', $data($changed))->assertUnprocessable()->assertJsonValidationErrors('token');
    expect(TaskRun::query()->where('task_key', 'backups.restore')->count())->toBe(2);
    $this->travelBack();
});

it('exports each referenced media file once and leaves no published archive on a missing source', function (): void {
    $actor = backupTestActor();
    $organization = Organization::factory()->create();
    $item = Item::forceCreate(['organization_id' => $organization->id, 'name' => 'Photo fixture']);
    $prefix = 'inventory/items/'.$organization->id.'/'.$item->id.'/';
    $primary = $prefix.Str::uuid().'.webp';
    $gallery = $prefix.Str::uuid().'.webp';
    $item->forceFill(['image' => $primary, 'image_header' => $primary, 'images' => [$primary, $gallery]])->saveQuietly();
    Storage::disk('local')->put($primary, 'fixture-primary');
    Storage::disk('local')->put($gallery, 'fixture-gallery');

    $exporter = app(BackupExporter::class);
    $archives = app(BackupArchives::class);
    $reader = app(BackupReader::class);
    $withMedia = $exporter->create('with media', null, true, actor: $actor->id);
    $reader->open($archives->path($withMedia['name']), null, function ($zip, $manifest) use ($primary, $gallery): void {
        $media = array_filter(array_keys($manifest->checksums), fn ($name) => str_starts_with($name, 'media/'));
        expect($manifest->includesMedia)->toBeTrue()
            ->and(array_values($media))->toBe(['media/'.$primary, 'media/'.$gallery])
            ->and($zip->getFromName('media/'.$primary))->toBe('fixture-primary')
            ->and($zip->getFromName('media/'.$gallery))->toBe('fixture-gallery')
            ->and($manifest->stats['items'])->toBe(1)
            ->and($manifest->checksums['media/'.$primary])->toBe(hash('sha256', 'fixture-primary'));
    });
    Storage::disk('local')->delete($gallery);
    $withoutMedia = $exporter->create('without media', null, false, actor: $actor->id);
    $reader->open($archives->path($withoutMedia['name']), null, function ($zip, $manifest): void {
        expect($manifest->includesMedia)->toBeFalse()
            ->and(array_filter(array_keys($manifest->checksums), fn ($name) => str_starts_with($name, 'media/')))->toBe([])
            ->and($manifest->stats['items'])->toBe(1);
    });
    expect(fn () => $exporter->create('missing media', null, true, actor: $actor->id))->toThrow(BackupFailure::class);
    expect($archives->list())->toHaveCount(2);
});

it('rejects native archives with altered tables, manifest counts, schema binding or unreferenced media before consumption', function (): void {
    $actor = backupTestActor();
    $archives = app(BackupArchives::class);
    $reader = app(BackupReader::class);
    $source = app(BackupExporter::class)->create('preflight fixture', null, false, actor: $actor->id);
    $members = $reader->open($archives->path($source['name']), null, function (ZipArchive $zip): array {
        $data = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $data[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
        }

        return $data;
    });

    $cases = [
        'table checksum' => [function (array $files): array {
            $files['data/items.json'] = '[{}]';

            return $files;
        }, 'invalid_archive'],
        'row count' => [function (array $files): array {
            $manifest = json_decode($files['manifest.json'], true, flags: JSON_THROW_ON_ERROR);
            $manifest['stats']['items']++;
            $files['manifest.json'] = json_encode($manifest, JSON_THROW_ON_ERROR);

            return $files;
        }, 'invalid_archive'],
        'application key' => [function (array $files): array {
            $schema = json_decode($files['schema.json'], true, flags: JSON_THROW_ON_ERROR);
            $schema['key_binding'] = str_repeat('0', 64);
            $files['schema.json'] = json_encode($schema, JSON_THROW_ON_ERROR);
            $manifest = json_decode($files['manifest.json'], true, flags: JSON_THROW_ON_ERROR);
            $manifest['checksums']['schema.json'] = hash('sha256', $files['schema.json']);
            $files['manifest.json'] = json_encode($manifest, JSON_THROW_ON_ERROR);

            return $files;
        }, 'app_key_mismatch'],
        'unreferenced media' => [function (array $files): array {
            $member = 'media/inventory/items/100/200/aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa.webp';
            $files[$member] = 'unreferenced';
            $manifest = json_decode($files['manifest.json'], true, flags: JSON_THROW_ON_ERROR);
            $manifest['includes_media'] = true;
            $manifest['checksums'][$member] = hash('sha256', $files[$member]);
            $files['manifest.json'] = json_encode($manifest, JSON_THROW_ON_ERROR);

            return $files;
        }, 'invalid_archive'],
    ];

    $directory = $archives->staging();
    try {
        $builder = new EncryptedZipArchive(app(ZipArchiveBuilder::class), config('backup_import.archive.encryption_key'));
        foreach ($cases as $name => [$mutate, $reason]) {
            $path = $builder->build($directory, function (ZipArchive $zip) use ($members, $mutate): void {
                foreach ($mutate($members) as $member => $contents) {
                    $zip->addFromString($member, $contents);
                }
            });
            $consumed = false;
            try {
                $reader->open($path, null, function () use (&$consumed): void {
                    $consumed = true;
                });
                $this->fail('Accepted malformed archive: '.$name);
            } catch (BackupFailure $failure) {
                expect($failure->reason)->toBe($reason)
                    ->and($consumed)->toBeFalse();
            }
        }
    } finally {
        File::deleteDirectory($directory);
    }
});

it('rolls back restored data and only newly written photos on a media conflict, then restores the archive successfully', function (): void {
    $actor = backupTestActor();
    $organization = Organization::factory()->create();
    $item = Item::forceCreate(['organization_id' => $organization->id, 'name' => 'Original item']);
    $prefix = 'inventory/items/'.$organization->id.'/'.$item->id.'/';
    $primary = $prefix.Str::uuid().'.webp';
    $gallery = $prefix.Str::uuid().'.webp';
    $image = imagecreatetruecolor(2, 2);
    ob_start();
    try {
        imagewebp($image);
        $bytes = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    $item->forceFill(['image' => $primary, 'images' => [$gallery]])->saveQuietly();
    $disk = Storage::disk('local');
    $disk->put($primary, $bytes);
    $disk->put($gallery, $bytes);

    $archives = app(BackupArchives::class);
    $restore = app(BackupRestorer::class);
    $archive = app(BackupExporter::class)->create('restore media fixture', null, true, actor: $actor->id);
    $path = $archives->path($archive['name']);

    // Simulate a different current database with no references to the archived images.
    $item->forceFill(['name' => 'Current item', 'image' => null, 'images' => null])->saveQuietly();
    $disk->delete($primary);
    $disk->put($gallery, 'different existing file');
    $epoch = DB::table('backup_restore_state')->where('id', 1)->value('epoch');

    try {
        $restore->restore($path, null, $actor->id, true);
        $this->fail('Restore overwrote an existing conflicting file');
    } catch (BackupFailure $failure) {
        expect($failure->reason)->toBe('media_conflict');
    }
    expect($item->fresh()->name)->toBe('Current item')
        ->and($item->fresh()->image)->toBeNull()
        ->and($disk->exists($primary))->toBeFalse()
        ->and($disk->get($gallery))->toBe('different existing file')
        ->and(DB::table('backup_restore_state')->where('id', 1)->value('epoch'))->toBe($epoch);

    $disk->delete($gallery);
    $result = $restore->restore($path, null, $actor->id, true);
    expect($result['media_count'])->toBe(2)
        ->and($item->fresh()->name)->toBe('Original item')
        ->and($item->fresh()->image)->toBe($primary)
        ->and($disk->get($primary))->toBe($bytes)
        ->and($disk->get($gallery))->toBe($bytes);

    // Reusing the same restorer does not carry media state between operations.
    expect($restore->restore($path, null, $actor->id, true)['media_count'])->toBe(0)
        ->and($disk->get($primary))->toBe($bytes)
        ->and($disk->get($gallery))->toBe($bytes);
});

it('exposes paginated encrypted backup operations through the mobile API with dedicated permissions', function (): void {
    $base = 'http://api.skrynya.test/api/v1/backups';
    $this->getJson($base)->assertUnauthorized();
    $viewer = User::factory()->create();
    $viewer->globalPermissions()->attach(Permission::firstOrCreate(['name' => 'backups.view', 'guard_name' => 'web']));
    $this->withToken($viewer->createToken('viewer', ['mobile'], now()->addHour())->plainTextToken);
    $this->getJson($base)->assertOk()->assertJsonPath('capabilities.canCreate', false);
    $this->postJson($base, ['include_media' => false])->assertForbidden();
    $this->postJson($base.'/inspect', ['filename' => 'backup-test.zip'])->assertForbidden();
    $this->postJson($base.'/restore', ['token' => 'invalid'])->assertForbidden();
    $this->deleteJson($base.'/backup-test.zip')->assertForbidden();

    app('auth')->forgetGuards();
    $actor = backupTestActor();
    $this->withToken($actor->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    Bus::fake([RunBackgroundTask::class]);
    $queued = $this->postJson($base, ['name' => 'Mobile backup', 'include_media' => false])->assertAccepted()
        ->assertJsonPath('data.key', 'backups.create')->assertJsonPath('data.status', 'queued');
    ApiContractShape::assert($queued, '/backups', 'post');
    $run = TaskRun::query()->findOrFail($queued->json('data.id'));
    app(TaskRunner::class)->run($run->id);
    $name = $run->fresh()->result['name'];

    $this->travel(61)->seconds();
    $list = $this->getJson($base.'?per_page=1')->assertOk()
        ->assertJsonPath('pagination.total', 1)->assertJsonPath('data.0.name', $name)
        ->assertJsonPath('has_encryption_key', true)->assertJsonPath('capabilities.canRestore', true);
    ApiContractShape::assert($list, '/backups');
    $this->get($base.'/'.$name.'/download')->assertOk()->assertDownload($name);
    $this->deleteJson($base.'/'.$name)->assertNoContent();
    $this->getJson($base)->assertJsonPath('pagination.total', 0);
    $this->travelBack();
});

it('requires current mobile account password and consumes the verified restore token exactly once', function (): void {
    $base = 'http://api.skrynya.test/api/v1/backups';
    $actor = backupTestActor();
    $this->withToken($actor->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    Bus::fake([RunBackgroundTask::class]);
    $archive = app(BackupExporter::class)->create('API restore', null, false, actor: $actor->id);
    $preview = $this->postJson($base.'/inspect', ['filename' => $archive['name']])->assertOk()
        ->assertJsonPath('data.preview.version', '4.0.0')->assertJsonPath('data.preview.legacy', false);
    ApiContractShape::assert($preview, '/backups/inspect', 'post');
    $data = ['token' => $preview->json('data.token'), 'password' => 'wrong', 'confirm' => true, 'restore_media' => false];
    $this->postJson($base.'/restore', $data)->assertUnprocessable()->assertJsonValidationErrors('password');
    expect(TaskRun::query()->where('task_key', 'backups.restore')->count())->toBe(0);
    $this->travel(61)->seconds();
    $data['password'] = 'current-password';
    $queued = $this->postJson($base.'/restore', $data)->assertAccepted()
        ->assertJsonPath('data.key', 'backups.restore');
    ApiContractShape::assert($queued, '/backups/restore', 'post');
    $run = TaskRun::query()->findOrFail($queued->json('data.id'));
    expect($run->parameters['filename'])->toBe($archive['name'])
        ->and($run->parameters)->not->toHaveKeys(['password', 'token', 'confirm']);
    $this->postJson($base.'/restore', $data)->assertUnprocessable()->assertJsonValidationErrors('token');
    $this->getJson('http://api.skrynya.test'.$queued->json('data.href'))->assertOk();
    $this->travelBack();
});

it('restores a native archive that predates the nullable container placement layout column', function (): void {
    $actor = backupTestActor();
    $org = Organization::factory()->create();
    $container = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Old container', 'code' => 'OLD']);
    DB::table('layout_positions')->insert(['id' => $container->id, 'organization_id' => $org->id, 'container_id' => $container->id, 'x' => 10, 'z' => 20, 'yaw' => 0]);
    $archives = app(BackupArchives::class);
    $source = app(BackupExporter::class)->create('old layout fixture', null, false, actor: $actor->id);
    $members = app(BackupReader::class)->open($archives->path($source['name']), null, function (ZipArchive $zip): array {
        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $files[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
        }

        return $files;
    });
    $metadata = app(BackupSchema::class)->metadata(['item_container_id', 'item_room_id', 'equipment_id']);
    $members['schema.json'] = json_encode($metadata, JSON_THROW_ON_ERROR);
    $rows = json_decode($members['data/layout_positions.json'], true, flags: JSON_THROW_ON_ERROR);
    foreach ($rows as &$row) {
        unset($row['item_container_id'], $row['item_room_id'], $row['equipment_id']);
    }
    unset($row);
    $members['data/layout_positions.json'] = json_encode($rows, JSON_THROW_ON_ERROR);
    $manifest = json_decode($members['manifest.json'], true, flags: JSON_THROW_ON_ERROR);
    foreach (['schema.json', 'data/layout_positions.json'] as $member) {
        $manifest['checksums'][$member] = hash('sha256', $members[$member]);
    }
    $members['manifest.json'] = json_encode($manifest, JSON_THROW_ON_ERROR);
    $directory = $archives->staging();
    try {
        $builder = new EncryptedZipArchive(app(ZipArchiveBuilder::class), config('backup_import.archive.encryption_key'));
        $path = $builder->build($directory, function (ZipArchive $zip) use ($members): void {
            foreach ($members as $name => $contents) {
                $zip->addFromString($name, $contents);
            }
        });
        DB::table('layout_positions')->delete();
        app(BackupRestorer::class)->restore($path, null, $actor->id, false);
        $position = DB::table('layout_positions')->sole();
        expect($position->container_id)->toBe($container->id)->and($position->x)->toBe(10)->and($position->item_container_id)->toBeNull();
    } finally {
        File::deleteDirectory($directory);
    }
});
