<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class BackupKey extends Command
{
    protected $signature = 'wisal:backup-key';

    protected $description = 'Generate a value for BACKUP_ENCRYPTION_KEY (store a copy off-server)';

    public function handle(): int
    {
        $this->line('BACKUP_ENCRYPTION_KEY=base64:' . base64_encode(sodium_crypto_secretstream_xchacha20poly1305_keygen()));

        return self::SUCCESS;
    }
}
