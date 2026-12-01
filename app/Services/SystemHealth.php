<?php

namespace App\Services;

use App\Models\BackupRun;
use App\Models\SystemHeartbeat;
use Illuminate\Support\Facades\DB;

/**
 * Read-only health information for the super-admin status page.
 * Never executes shell commands. Values that are not measured are reported as null ("not available").
 */
class SystemHealth
{
    public function database(): array
    {
        try {
            $start = microtime(true);
            DB::select('SELECT 1');
            $version = DB::selectOne('SELECT VERSION() AS v')->v ?? null;

            return ['ok' => true, 'latency_ms' => round((microtime(true) - $start) * 1000, 1), 'version' => $version, 'driver' => DB::connection()->getDriverName()];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => class_basename($e)];
        }
    }

    public function scheduler(): array
    {
        $beat = SystemHeartbeat::query()->find('scheduler');

        return ['last_ran_at' => $beat?->last_ran_at, 'healthy' => $beat?->last_ran_at?->gt(now()->subMinutes(10)) ?? false];
    }

    public function queue(): array
    {
        $beat = SystemHeartbeat::query()->find('queue');

        return [
            'driver' => config('queue.default'),
            'pending' => config('queue.default') === 'database' ? DB::table('jobs')->count() : null,
            'failed' => DB::table('failed_jobs')->count(),
            'failed_last_24h' => DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count(),
            'last_worker_run' => $beat?->last_ran_at,
        ];
    }

    public function mail(): array
    {
        return ['configured' => Mailer::isConfigured(), 'driver' => config('mail.default')];
    }

    public function backup(): array
    {
        $last = BackupRun::query()->where('status', 'succeeded')->latest('finished_at')->first();
        $lastFailed = BackupRun::query()->where('status', 'failed')->latest('finished_at')->first();

        return [
            'last_success' => $last?->finished_at,
            'last_verified' => BackupRun::query()->whereNotNull('verified_at')->latest('verified_at')->value('verified_at'),
            'last_size' => $last?->size,
            'last_failure' => $lastFailed?->finished_at,
            'last_failure_error' => $lastFailed?->error,
            'key_configured' => app(BackupService::class)->key() !== null,
        ];
    }

    /** Measured size of uploaded media (sum of stored sizes). */
    public function mediaSize(): ?int
    {
        try {
            return (int) DB::table('media')->whereNull('deleted_at')->sum('size');
        } catch (\Throwable) {
            return null;
        }
    }

    public function environment(): array
    {
        return [
            'env' => app()->environment(),
            'debug' => (bool) config('app.debug'),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'url' => config('app.url'),
            'https' => str_starts_with((string) config('app.url'), 'https://'),
            'disk_free' => function_exists('disk_free_space') ? @disk_free_space(storage_path()) ?: null : null,
        ];
    }
}
