<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class Backup extends Command
{
    protected $signature = 'wisal:backup {--no-verify} {--no-prune}';

    protected $description = 'Encrypted backup of database and uploaded files, then verify and prune by retention';

    public function handle(BackupService $service): int
    {
        $run = $service->run();
        if ($run->status !== 'succeeded') {
            $this->error('Backup failed: ' . $run->error);

            return self::FAILURE;
        }
        $this->info("Backup #{$run->id} written: {$run->path} (" . number_format($run->size) . ' bytes)');
        if (! $this->option('no-verify')) {
            $this->line($service->verify($run) ? 'Verified: archive decrypts and is consistent.' : 'VERIFY FAILED');
        }
        if (! $this->option('no-prune')) {
            $n = $service->prune((int) config('wisal_backup.retention_days'));
            $this->line("Pruned {$n} backup(s) older than " . config('wisal_backup.retention_days') . ' days.');
        }

        return self::SUCCESS;
    }
}
