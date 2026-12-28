<?php

use App\Services\OpenApi\MobileOpenApi;

it('bundles each existing mobile module independently with only its transitive references', function (): void {
    $directory = dirname(base_path()).'/openapi';
    $root = json_decode(file_get_contents($directory.'/openapi.json'), true, flags: JSON_THROW_ON_ERROR);
    $expected = [];
    $ids = [];
    foreach ($root['paths'] as $path => $reference) {
        [$relative, $key] = explode('#/', $reference['$ref'], 2);
        $module = basename($relative, '.json');
        $expected[$module][] = $path;
        $source = json_decode(file_get_contents($directory.'/'.$relative), true, flags: JSON_THROW_ON_ERROR);
        foreach ($source[$key] as $method => $operation) {
            $ids[$path][$method] = $operation['operationId'];
        }
    }
    $mobile = app(MobileOpenApi::class);
    $modules = $mobile->modules();
    expect(array_key_first($modules))->toBe('auth')
        ->and(array_keys($modules))->toEqualCanonicalizing(array_keys($expected));

    foreach ($modules as $module => $label) {
        $document = json_decode(json_encode($mobile->document($module), JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
        expect($document['info']['title'])->toBe($label)
            ->and(array_keys($document['paths']))->toBe($expected[$module])
            ->and($document['security'])->toBe($root['security']);
        foreach ($document['paths'] as $path => $item) {
            foreach ($item as $method => $operation) {
                expect($operation['operationId'])->toBe($ids[$path][$method]);
            }
        }
        array_walk_recursive($document, function ($value, $key) use ($document): void {
            if ($key !== '$ref') {
                return;
            }
            expect($value)->toStartWith('#/components/');
            $target = $document;
            foreach (explode('/', substr($value, 2)) as $part) {
                expect($target)->toHaveKey($part);
                $target = $target[$part];
            }
        });
    }
    $auth = $mobile->document('auth');
    expect(array_keys((array) $auth->paths))->toBe(['/auth/token'])
        ->and(array_keys((array) $auth->components->schemas))->toContain('auth.TokenRequest')
        ->not->toContain('backups.ArchivePage', 'items.ItemResponse');
    expect($mobile->document('backups')->components->schemas)->toHaveProperty('backups.ArchivePage');
    expect($mobile->document('missing'))->toBeNull();
});
