<?php

use App\Database\Identifiers\LocalWorkerIdResolver;
use App\Models\User;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Skrynya\Laravel\Shortflake\Shortflake;
use Symfony\Component\Process\Process;

it('generates increasing JavaScript-safe IDs without a database state table', function (): void {
    expect(Schema::hasTable('shortflake_state'))->toBeFalse();
    $first = app(Shortflake::class)->next();
    $second = app(Shortflake::class)->next();
    expect($first)->toBeGreaterThan(0)->toBeLessThanOrEqual(Shortflake::MAX)
        ->and($second)->toBeGreaterThan($first)->toBeLessThanOrEqual(Shortflake::MAX);
});

it('generates non-incrementing user and passkey IDs', function (): void {
    $user = User::factory()->create();
    $passkey = $user->passkeys()->create([
        'name' => 'Test key',
        'credential_id' => 'synthetic-credential',
        'credential' => [],
    ]);

    expect($user->id)->toBeInt()->toBeGreaterThan(0)->toBeLessThanOrEqual(Shortflake::MAX)
        ->and($passkey->id)->toBeInt()->toBeGreaterThan($user->id)->toBeLessThanOrEqual(Shortflake::MAX)
        ->and($user->getIncrementing())->toBeFalse()
        ->and($passkey->getIncrementing())->toBeFalse();
});

it('supports queued and failed jobs without a database identity sequence', function (): void {
    $queue = Queue::connection('database');
    $id = $queue->pushRaw('{}');
    expect((int) $id)->toBeGreaterThan(0)->toBeLessThanOrEqual(Shortflake::MAX)
        ->and(DB::table('jobs')->where('id', $id)->exists())->toBeTrue();

    $uuid = (string) Str::uuid();
    $logged = app('queue.failer')->log('database', 'default', json_encode(['uuid' => $uuid]), new RuntimeException('synthetic failure'));
    expect($logged)->toBe($uuid)
        ->and((int) DB::table('failed_jobs')->where('uuid', $uuid)->value('id'))->toBeGreaterThan((int) $id)->toBeLessThanOrEqual(Shortflake::MAX);
});

it('assigns distinct worker slots and releases them without persisting identifiers', function (): void {
    $directory = storage_path('framework/shortflake-workers-test-'.bin2hex(random_bytes(8)));
    $first = new LocalWorkerIdResolver($directory, 0);
    $second = new LocalWorkerIdResolver($directory, 0);

    try {
        expect($first->resolve())->toBe(0)
            ->and($second->resolve())->toBe(1);
        expect(file_get_contents($directory.'/0-0.lock'))->toBe('');
        unset($first);
        $replacement = new LocalWorkerIdResolver($directory, 0);
        expect($replacement->resolve())->toBe(0);
        unset($replacement);
    } finally {
        unset($first, $second);
        (new Filesystem)->deleteDirectory($directory);
    }
});

it('leases different worker IDs across independent PHP processes', function (): void {
    $directory = storage_path('framework/shortflake-workers-test-'.bin2hex(random_bytes(8)));
    $resolver = new LocalWorkerIdResolver($directory, 7);
    $script = 'require $argv[1]; $resolver = new App\\Database\\Identifiers\\LocalWorkerIdResolver($argv[2], 7); echo $resolver->resolve();';

    try {
        expect($resolver->resolve())->toBe(0);
        $process = new Process([PHP_BINARY, '-r', $script, base_path('vendor/autoload.php'), $directory]);
        $process->mustRun();
        expect($process->getOutput())->toBe('1');
    } finally {
        unset($resolver);
        (new Filesystem)->deleteDirectory($directory);
    }
});
