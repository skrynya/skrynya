<?php

namespace App\Services\SystemInfo;

use Illuminate\Http\Request;
use Illuminate\Support\Number;
use Skrynya\Laravel\SystemInfo\SystemInfo;

/** Read-only, allowlisted diagnostics. Never return secrets, connection URLs or raw exceptions. */
final readonly class SystemInfoService
{
    public function __construct(private SystemInfo $systemInfo, private SearchDiagnostics $searchDiagnostics) {}

    /** @return array<string, mixed> */
    public function snapshot(Request $request): array
    {
        $version = config('changelog.current_version');
        $system = $this->systemInfo->snapshot($request, is_string($version) && $version !== '' ? $version : null);
        $application = $system->application;
        $server = $system->server;
        $php = $system->php;
        $db = $system->database;
        $disk = $system->storage;
        $runtime = $system->runtime;
        $search = $this->searchDiagnostics->snapshot($db->status->value);
        $isCaddy = $server->webServer !== null && str_contains(strtolower($server->webServer), 'caddy');

        return [
            'checkedAt' => $system->checkedAt->format(DATE_ATOM),
            'metrics' => [
                $this->metric('application', 'logos:laravel', $application->version ?? $this->unknown(), 'Laravel '.$application->laravelVersion),
                $this->metric('php', 'bxl:php', $php->version, $this->size($php->memoryUsageBytes).' / '.($php->memoryLimit ?? $this->unknown())),
                $this->metric('database_size', 'logos:postgresql', $this->size($db->sizeBytes), 'PostgreSQL', $db->status->value),
                $this->metric('disk', 'hard-drive', $disk->usedPercentage === null ? $this->unknown() : $disk->usedPercentage.'%', $this->size($disk->freeBytes).' '.__('system_info.free'), progress: $disk->usedPercentage),
            ],
            'sections' => [
                $this->section('application', 'logos:laravel', [
                    $this->field('name', $application->name),
                    $this->field('version', $application->version),
                    $this->field('laravel', $application->laravelVersion),
                    $this->field('environment', $application->environment),
                    $this->flag('debug', $application->debug, warning: true),
                    $this->flag('maintenance', $application->maintenance, warning: true),
                    $this->field('timezone', $application->timezone),
                    $this->field('locale', $application->locale),
                    $this->field('fallback_locale', $application->fallbackLocale),
                ]),
                $this->section('server', 'server', [
                    $this->field('os', $server->os),
                    $this->field('kernel', $server->kernel),
                    $this->field('architecture', $server->architecture),
                    $this->field('runtime', $php->sapi),
                    $this->field('web_server', $server->webServer, icon: $isCaddy ? 'selfhst:caddy' : null),
                    $this->field('hostname', $server->hostname),
                ]),
                $this->section('php', 'bxl:php', [
                    $this->field('version', $php->version),
                    $this->field('memory_limit', $php->memoryLimit),
                    $this->field('current_memory', $this->size($php->memoryUsageBytes)),
                    $this->field('peak_memory', $this->size($php->peakMemoryUsageBytes)),
                    $this->field('execution_time', $php->maxExecutionTimeSeconds === null ? null : $php->maxExecutionTimeSeconds.' s'),
                    $this->field('upload_limit', $php->uploadMaxFilesize),
                    $this->field('post_limit', $php->postMaxSize),
                    $this->flag('opcache', $php->opcacheEnabled),
                    $this->flag('jit', $php->jitEnabled),
                ]),
                $this->section('database', 'logos:postgresql', [
                    $this->status('connection', $db->status->value),
                    $this->field('driver', $db->driver),
                    $this->field('version', $db->version),
                    $this->field('database_size', $this->size($db->sizeBytes)),
                ]),
                $this->section('storage', 'hard-drive', [
                    $this->field('disk_total', $this->size($disk->totalBytes)),
                    $this->field('disk_used', $this->size($disk->usedBytes)),
                    $this->field('disk_free', $this->size($disk->freeBytes)),
                    $this->flag('storage_writable', $disk->storageWritable, goodWhen: true),
                    $this->flag('cache_writable', $disk->bootstrapCacheWritable, goodWhen: true),
                ]),
                $this->section('services', 'layers', [
                    $this->status('redis', $system->service('redis')?->status->value ?? 'unknown', icon: 'logos:redis'),
                    $this->field('cache_driver', $runtime->cacheStore),
                    $this->field('session_driver', $runtime->sessionDriver),
                    $this->field('queue_driver', $runtime->queueConnection),
                    $this->field('background_queue', config('background_tasks.queue.connection') ?? $runtime->queueConnection),
                    $this->flag('config_cached', $runtime->configurationCached),
                    $this->flag('routes_cached', $runtime->routesCached),
                    $this->flag('events_cached', $runtime->eventsCached),
                ]),
                $this->section('search', $search['index'] !== null ? 'selfhst:meilisearch-dark' : 'logos:postgresql', [
                    $this->field('search_driver', 'Scout / '.$search['driver']),
                    $this->status('connection', $search['status']),
                    ...($search['index'] !== null ? [
                        $this->field('meili_version', $search['version']),
                        $this->field('search_index', $search['index']),
                        $this->status('index_status', $search['indexStatus'] ?? 'unknown'),
                        $this->field('indexed_documents', $search['documents']),
                        $this->status('index_activity', $search['indexing'] === null ? 'unknown' : ($search['indexing'] ? 'indexing' : 'idle')),
                        $this->field('search_fallback', 'PostgreSQL'),
                        $this->field('latest_rebuild', $search['rebuildStatus'] === null ? __('system_info.no_runs') : __('background_tasks.status.'.$search['rebuildStatus']), match ($search['rebuildStatus']) {
                            'completed' => 'success',
                            'failed' => 'error',
                            'running', 'queued' => 'warning',
                            default => 'neutral',
                        }),
                        ...($search['rebuildAt'] !== null ? [$this->field('latest_rebuild_at', $search['rebuildAt'])] : []),
                    ] : []),
                ], darkIcon: $search['index'] !== null ? 'selfhst:meilisearch-light' : null),
            ],
        ];
    }

    private function size(?int $bytes): string
    {
        return $bytes === null ? $this->unknown() : Number::fileSize($bytes, 1);
    }

    private function unknown(): string
    {
        return __('system_info.unknown');
    }

    /** @return array{key:string,label:string,value:string,tone:?string,icon:?string,darkIcon:?string} */
    private function field(string $key, mixed $value, ?string $tone = null, ?string $icon = null, ?string $darkIcon = null): array
    {
        return ['key' => $key, 'label' => __("system_info.$key"), 'value' => is_scalar($value) && $value !== '' ? (string) $value : $this->unknown(), 'tone' => $tone, 'icon' => $icon, 'darkIcon' => $darkIcon];
    }

    /** @return array{key:string,label:string,value:string,tone:?string,icon:?string,darkIcon:?string} */
    private function flag(string $key, ?bool $enabled, bool $warning = false, bool $goodWhen = false): array
    {
        if ($enabled === null) {
            return $this->field($key, null);
        }

        return $this->field($key, __('system_info.'.($enabled ? 'enabled' : 'disabled')), $warning ? ($enabled ? 'warning' : 'neutral') : ($enabled ? 'success' : ($goodWhen ? 'error' : 'neutral')));
    }

    /** @return array{key:string,label:string,value:string,tone:?string,icon:?string,darkIcon:?string} */
    private function status(string $key, string $status, ?string $icon = null): array
    {
        return $this->field($key, __("system_info.$status"), match ($status) {
            'connected', 'ready', 'idle' => 'success',
            'unavailable' => 'error',
            'index_missing', 'indexing' => 'warning',
            default => 'neutral',
        }, icon: $icon);
    }

    /** @param list<array{key:string,label:string,value:string,tone:?string,icon:?string,darkIcon:?string}> $fields
     * @return array<string,mixed>
     */
    private function section(string $key, string $icon, array $fields, ?string $darkIcon = null): array
    {
        return ['key' => $key, 'title' => __("system_info.$key"), 'icon' => $icon, 'darkIcon' => $darkIcon, 'fields' => $fields];
    }

    /** @return array<string,mixed> */
    private function metric(string $key, string $icon, string $value, string $detail, ?string $status = null, ?float $progress = null): array
    {
        return ['key' => $key, 'title' => __("system_info.$key"), 'icon' => $icon, 'value' => $value, 'detail' => $detail, 'status' => $status === null ? null : $this->status('connection', $status), 'progress' => $progress];
    }
}
