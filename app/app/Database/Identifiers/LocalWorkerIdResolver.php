<?php

namespace App\Database\Identifiers;

use RuntimeException;
use Skrynya\Laravel\Shortflake\Contracts\WorkerIdResolver;
use Skrynya\Laravel\Shortflake\Shortflake;

/**
 * An exclusive worker-slot lease for PHP-FPM, Queue and CLI on one filesystem.
 * Lock files are empty; no timestamps, sequence counters or issued IDs are persisted.
 */
final class LocalWorkerIdResolver implements WorkerIdResolver
{
    /** @var resource|null */
    private $lock = null;

    private ?int $workerId = null;

    public function __construct(
        private readonly ?string $directory = null,
        private readonly ?int $datacenterId = null,
    ) {}

    public function resolve(): int
    {
        if ($this->workerId !== null) {
            return $this->workerId;
        }

        $directory = $this->directory ?? storage_path('framework/shortflake-workers');
        $datacenter = $this->datacenterId ?? (int) config('shortflake.datacenter_id');
        if (! is_dir($directory) && ! @mkdir($directory, 0770, true) && ! is_dir($directory)) {
            throw new RuntimeException('Could not create the Shortflake worker lock directory.');
        }

        $deadline = hrtime(true) + 1_000_000_000;
        do {
            for ($worker = 0; $worker <= Shortflake::MAX_WORKER_ID; $worker++) {
                $handle = @fopen($directory.'/'.$datacenter.'-'.$worker.'.lock', 'c');
                if ($handle === false) {
                    throw new RuntimeException('Could not open a Shortflake worker lock.');
                }

                if (flock($handle, LOCK_EX | LOCK_NB)) {
                    $this->lock = $handle;
                    $this->workerId = $worker;

                    return $worker;
                }

                fclose($handle);
            }

            usleep(1000);
        } while (hrtime(true) < $deadline);

        throw new RuntimeException('All 16 Shortflake worker IDs are in use for this datacenter.');
    }

    public function __destruct()
    {
        if (is_resource($this->lock)) {
            flock($this->lock, LOCK_UN);
            fclose($this->lock);
        }
    }
}
