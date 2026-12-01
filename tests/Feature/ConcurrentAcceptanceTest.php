<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Exceptions\CapacityExceededException;
use App\Models\Registration;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Real concurrency: N forked PHP processes try to accept different requests for
 * the same offering at the same instant, each with its own DB connection.
 * Requires MySQL/MariaDB (row locks) and the pcntl extension.
 */
class ConcurrentAcceptanceTest extends TestCase
{
    use DatabaseMigrations;

    public function test_parallel_acceptance_never_exceeds_capacity(): void
    {
        if (! function_exists('pcntl_fork') || DB::getDriverName() === 'sqlite') {
            $this->markTestSkipped('Needs pcntl and MySQL/MariaDB.');
        }
        $capacity = 3;
        $workers = 8;
        $p = $this->program(['capacity' => $capacity]);
        $svc = app(RegistrationService::class);
        $ids = [];
        for ($i = 0; $i < $workers; $i++) {
            $ids[] = $svc->submit($p, $this->registrationPayload(['full_name' => 'متقدم ' . $i, 'phone' => '05512300' . sprintf('%02d', $i)]))->id;
        }
        $admin = $this->superAdmin();
        DB::disconnect();

        $start = microtime(true) + 1.0;
        $pids = [];
        foreach ($ids as $id) {
            $pid = pcntl_fork();
            if ($pid === 0) {
                DB::purge();
                DB::reconnect();
                while (microtime(true) < $start) {
                    usleep(200);
                }
                try {
                    app(RegistrationService::class)->changeStatus(Registration::query()->find($id), RegistrationStatus::Accepted, $admin);
                    exit(0);
                } catch (CapacityExceededException) {
                    exit(10);
                } catch (\Throwable $e) {
                    fwrite(STDERR, $e->getMessage());
                    exit(20);
                }
            }
            $pids[] = $pid;
        }
        $codes = [];
        foreach ($pids as $pid) {
            pcntl_waitpid($pid, $status);
            $codes[] = pcntl_wexitstatus($status);
        }
        DB::reconnect();

        $this->assertSame($capacity, Registration::query()->where('status', 'accepted')->count(), 'accepted seats never exceed capacity');
        $this->assertSame($capacity, count(array_filter($codes, fn ($c) => $c === 0)));
        $this->assertSame($workers - $capacity, count(array_filter($codes, fn ($c) => $c === 10)), 'the rest were refused for capacity, not errors');
    }
}
