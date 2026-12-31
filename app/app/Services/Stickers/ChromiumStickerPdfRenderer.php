<?php

namespace App\Services\Stickers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;

final class ChromiumStickerPdfRenderer implements StickerPdfRenderer
{
    public function render(array $job): string
    {
        $entry = base_path('bootstrap/sticker-renderer/render.mjs');
        $node = (string) config('stickers.node_binary');
        $chromium = (string) config('stickers.chromium_binary');
        abort_unless(is_file($entry) && is_executable($node) && is_executable($chromium), 503);

        // Bound simultaneous Chromium processes independently of per-user request limits.
        $lock = Cache::lock('stickers:pdf-render', 60);
        abort_unless($lock->get(), 503);
        $directory = storage_path('app/private/sticker-render-'.Str::uuid());
        try {
            abort_unless(mkdir($directory, 0700), 503);
            $render = $this->process([$node, '--max-old-space-size=256', $entry], $directory, 15);
            $render->setInput(json_encode($job, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
            $render->run();
            if ($render->getExitCode() === 2) {
                throw ValidationException::withMessages(['records' => __('stickers.pdf_invalid_job')]);
            }
            abort_unless($render->isSuccessful() && str_starts_with($render->getOutput(), '<!DOCTYPE html>') && strlen($render->getOutput()) <= 16 * 1024 * 1024, 503);
            $html = $directory.'/index.html';
            $pdf = $directory.'/stickers.pdf';
            abort_unless(file_put_contents($html, $render->getOutput()) !== false, 503);
            // No client-provided HTML, no page scripts, no remote resources, no shared profile.
            // Alpine Chromium's OS sandbox is unavailable under the standard Docker seccomp profile.
            $print = $this->process([
                $chromium, '--headless', '--no-sandbox', '--disable-gpu', '--disable-dev-shm-usage',
                '--disable-background-networking', '--disable-extensions', '--disable-sync', '--no-first-run',
                '--host-resolver-rules=MAP * ~NOTFOUND', '--no-pdf-header-footer',
                '--user-data-dir='.$directory.'/profile', '--print-to-pdf='.$pdf, 'file://'.$html,
            ], $directory, 30);
            $print->run();
            abort_unless($print->isSuccessful() && is_file($pdf) && filesize($pdf) <= 32 * 1024 * 1024, 503);
            $bytes = file_get_contents($pdf);
            abort_unless(is_string($bytes) && str_starts_with($bytes, '%PDF-'), 503);

            return $bytes;
        } catch (ExceptionInterface) {
            abort(503);
        } finally {
            File::deleteDirectory($directory);
            $lock->release();
        }
    }

    /** @param list<string> $command */
    private function process(array $command, string $directory, int $timeout): Process
    {
        // Do not pass the database, storage, or application credentials to the renderer.
        $env = array_fill_keys(array_keys([...getenv(), ...$_ENV, ...$_SERVER]), false);
        $env['PATH'] = '/usr/local/bin:/usr/bin:/bin';
        $env['HOME'] = $directory;
        $env['XDG_CONFIG_HOME'] = $directory;
        $env['XDG_CACHE_HOME'] = $directory;
        $env['LANG'] = 'C.UTF-8';

        return new Process($command, $directory, $env, timeout: $timeout);
    }
}
