<?php

return [
    // base64-encoded 32-byte key. Generate with: php artisan wisal:backup-key
    // Keep a copy OUTSIDE the server (password manager): without it backups cannot be restored.
    'key' => env('BACKUP_ENCRYPTION_KEY'),
    'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 14),
];
