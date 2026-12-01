<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_encrypted_backup_verifies_and_restores_into_isolated_database(): void
    {
        $svc = app(BackupService::class);
        $run = $svc->run();
        $this->assertSame('succeeded', $run->status, (string) $run->error);
        $this->assertTrue($run->encrypted);
        $this->assertStringNotContainsString('CREATE TABLE', file_get_contents($run->path), 'file is encrypted');
        $this->assertTrue($svc->verify($run));

        $svc->restore($run->path, 'restore_test');
        $restored = DB::connection('restore_test')->table('pages')->where('system_key', 'about')->value('title');
        $this->assertSame(Page::system('about')->tr('title', 'ar'), json_decode($restored, true)['ar']);
        $this->assertSame(DB::table('pages')->count(), DB::connection('restore_test')->table('pages')->count());
        @unlink($run->path);
    }

    public function test_backup_refuses_without_key(): void
    {
        config(['wisal_backup.key' => null]);
        $run = app(BackupService::class)->run();
        $this->assertSame('failed', $run->status);
        $this->assertStringContainsString('BACKUP_ENCRYPTION_KEY', $run->error);
    }
}
