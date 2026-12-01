<?php

namespace App\Services;

use App\Models\BackupRun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use ZipArchive;

/**
 * Daily backup of the database (pure-PHP SQL dump, no shell needed – works on
 * shared hosting) and uploaded files, packed in a ZIP and encrypted with
 * libsodium secretstream (XChaCha20-Poly1305) using BACKUP_ENCRYPTION_KEY.
 *
 * Backups are written to storage/app/backups (outside the web root) and pruned
 * after the configured retention period.
 */
class BackupService
{
    private const CHUNK = 65536;

    public function directory(): string
    {
        return storage_path('app/backups');
    }

    public function key(): ?string
    {
        $raw = config('wisal_backup.key');
        if (blank($raw)) {
            return null;
        }
        $key = base64_decode(preg_replace('/^base64:/', '', $raw), true);

        return ($key !== false && strlen($key) === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES) ? $key : null;
    }

    public function run(): BackupRun
    {
        $run = BackupRun::query()->create(['status' => 'running', 'started_at' => now()]);
        $tmpDir = storage_path('app/backup-tmp/' . $run->id);
        try {
            $key = $this->key();
            if (! $key) {
                throw new \RuntimeException('BACKUP_ENCRYPTION_KEY is missing or invalid; refusing to write an unencrypted backup.');
            }
            File::ensureDirectoryExists($tmpDir);
            File::ensureDirectoryExists($this->directory());

            $sqlPath = $tmpDir . '/database.sql';
            $this->dumpDatabase($sqlPath);

            $zipPath = $tmpDir . '/backup.zip';
            $zip = new ZipArchive;
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Cannot create zip');
            }
            $zip->addFile($sqlPath, 'database.sql');
            foreach (['public', 'private'] as $dir) {
                $base = storage_path('app/' . $dir);
                if (! is_dir($base)) {
                    continue;
                }
                foreach (File::allFiles($base) as $file) {
                    $zip->addFile($file->getPathname(), 'files/' . $dir . '/' . $file->getRelativePathname());
                }
            }
            $zip->addFromString('manifest.json', json_encode(['created_at' => now()->toIso8601String(), 'app' => config('app.name'), 'version' => 1]));
            $zip->close();

            $final = $this->directory() . '/wisal-' . now()->format('Ymd-His') . '-' . $run->id . '.zip.enc';
            $this->encryptFile($zipPath, $final, $key);
            @chmod($final, 0600);

            $run->forceFill([
                'status' => 'succeeded',
                'path' => $final,
                'size' => filesize($final),
                'checksum' => hash_file('sha256', $final),
                'encrypted' => true,
                'finished_at' => now(),
            ])->save();
        } catch (\Throwable $e) {
            $run->forceFill(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 1000), 'finished_at' => now()])->save();
        } finally {
            File::deleteDirectory($tmpDir);
        }

        return $run;
    }

    /** Decrypts a backup and checks the archive integrity. Marks it verified. */
    public function verify(BackupRun $run): bool
    {
        $tmp = storage_path('app/backup-tmp/verify-' . $run->id . '.zip');
        try {
            if (! $run->path || ! is_file($run->path) || hash_file('sha256', $run->path) !== $run->checksum) {
                return false;
            }
            $this->decryptFile($run->path, $tmp, $this->key() ?? throw new \RuntimeException('no key'));
            $zip = new ZipArchive;
            $ok = $zip->open($tmp, ZipArchive::CHECKCONS) === true && $zip->locateName('database.sql') !== false;
            if ($ok) {
                $zip->close();
                $run->forceFill(['verified_at' => now()])->save();
            }

            return $ok;
        } finally {
            @unlink($tmp);
        }
    }

    /**
     * Restore a backup's database into the given connection (use an isolated
     * database for restore tests) and optionally its files into $filesTarget.
     */
    public function restore(string $encryptedPath, string $connection, ?string $filesTarget = null): void
    {
        $key = $this->key() ?? throw new \RuntimeException('BACKUP_ENCRYPTION_KEY missing');
        $tmpDir = storage_path('app/backup-tmp/restore-' . uniqid());
        File::ensureDirectoryExists($tmpDir);
        try {
            $zipPath = $tmpDir . '/backup.zip';
            $this->decryptFile($encryptedPath, $zipPath, $key);
            $zip = new ZipArchive;
            if ($zip->open($zipPath) !== true) {
                throw new \RuntimeException('Invalid archive');
            }
            $zip->extractTo($tmpDir . '/x');
            $zip->close();

            $db = DB::connection($connection);
            $db->statement('SET FOREIGN_KEY_CHECKS=0');
            $buffer = '';
            $handle = fopen($tmpDir . '/x/database.sql', 'r');
            while (($line = fgets($handle)) !== false) {
                if (str_starts_with($line, '-- ') || trim($line) === '') {
                    continue;
                }
                $buffer .= $line;
                if (str_ends_with(rtrim($line), ';')) {
                    $db->unprepared($buffer);
                    $buffer = '';
                }
            }
            fclose($handle);
            $db->statement('SET FOREIGN_KEY_CHECKS=1');

            if ($filesTarget && is_dir($tmpDir . '/x/files')) {
                File::copyDirectory($tmpDir . '/x/files', $filesTarget);
            }
        } finally {
            File::deleteDirectory($tmpDir);
        }
    }

    public function prune(int $days): int
    {
        $count = 0;
        BackupRun::query()->where('started_at', '<', now()->subDays($days))->get()->each(function (BackupRun $run) use (&$count) {
            if ($run->path && is_file($run->path)) {
                @unlink($run->path);
            }
            $run->delete();
            $count++;
        });

        return $count;
    }

    private function dumpDatabase(string $path): void
    {
        $pdo = DB::connection()->getPdo();
        $out = fopen($path, 'w');
        fwrite($out, "-- Wisal backup " . now()->toIso8601String() . "\nSET NAMES utf8mb4;\n");
        $tables = array_map(fn ($r) => array_values((array) $r)[0], DB::select('SHOW TABLES'));
        foreach ($tables as $table) {
            $create = (array) DB::selectOne("SHOW CREATE TABLE `$table`");
            fwrite($out, "DROP TABLE IF EXISTS `$table`;\n" . str_replace("\n", ' ', $create['Create Table']) . ";\n");
            $stmt = $pdo->query("SELECT * FROM `$table`", \PDO::FETCH_ASSOC);
            $batch = [];
            while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                $batch[] = '(' . implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)) . ')';
                if (count($batch) >= 200) {
                    fwrite($out, "INSERT INTO `$table` VALUES " . implode(',', $batch) . ";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                fwrite($out, "INSERT INTO `$table` VALUES " . implode(',', $batch) . ";\n");
            }
        }
        fclose($out);
    }

    private function encryptFile(string $in, string $out, string $key): void
    {
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
        $src = fopen($in, 'rb');
        $dst = fopen($out, 'wb');
        fwrite($dst, $header);
        $size = filesize($in);
        $read = 0;
        do {
            $chunk = fread($src, self::CHUNK);
            $read += strlen($chunk);
            $tag = $read >= $size ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE;
            fwrite($dst, sodium_crypto_secretstream_xchacha20poly1305_push($state, $chunk, '', $tag));
        } while ($read < $size);
        fclose($src);
        fclose($dst);
    }

    private function decryptFile(string $in, string $out, string $key): void
    {
        $src = fopen($in, 'rb');
        $dst = fopen($out, 'wb');
        $header = fread($src, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
        $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $key);
        $chunkSize = self::CHUNK + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;
        while (! feof($src)) {
            $chunk = fread($src, $chunkSize);
            if ($chunk === '' || $chunk === false) {
                break;
            }
            $res = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $chunk);
            if ($res === false) {
                throw new \RuntimeException('Backup decryption failed (wrong key or corrupted file)');
            }
            fwrite($dst, $res[0]);
            if ($res[1] === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
                break;
            }
        }
        fclose($src);
        fclose($dst);
    }
}
