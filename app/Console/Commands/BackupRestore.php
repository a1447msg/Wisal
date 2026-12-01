<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

/**
 * Restore test into an ISOLATED connection (e.g. "restore_test"). Restoring into
 * the live default connection requires --force-live and a typed confirmation.
 */
class BackupRestore extends Command
{
    protected $signature = 'wisal:backup-restore {path} {--connection=restore_test} {--files-to=} {--force-live}';

    protected $description = 'Restore an encrypted backup into an isolated database connection';

    public function handle(BackupService $service): int
    {
        $conn = $this->option('connection');
        if ($conn === config('database.default') && ! $this->option('force-live')) {
            $this->error('Refusing to restore into the live connection without --force-live.');

            return self::FAILURE;
        }
        if ($this->option('force-live') && $this->ask('Type RESTORE to overwrite the live database') !== 'RESTORE') {
            return self::FAILURE;
        }
        $service->restore($this->argument('path'), $conn, $this->option('files-to'));
        $this->info("Restored into connection [{$conn}].");

        return self::SUCCESS;
    }
}
