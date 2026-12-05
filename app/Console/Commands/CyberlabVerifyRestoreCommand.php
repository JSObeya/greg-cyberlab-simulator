<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use PDO;

class CyberlabVerifyRestoreCommand extends Command
{
    protected $signature = 'cyberlab:verify-restore {backup : Backup directory name under storage/app/private/backups}';

    protected $description = 'Verify backup SHA-256 integrity and test restoration into an isolated separate test SQLite environment.';

    public function handle(): int
    {
        $backupName = basename((string) $this->argument('backup'));
        $backupDir = storage_path('app/private/backups/'.$backupName);
        $manifestPath = $backupDir.'/manifest.json';

        if (! is_file($manifestPath)) {
            $this->error("Backup manifest not found at {$manifestPath}");

            return self::FAILURE;
        }

        $manifest = json_decode((string) File::get($manifestPath), true);
        if (! is_array($manifest) || empty($manifest['artifacts'])) {
            $this->error('Invalid backup manifest format.');

            return self::FAILURE;
        }

        // 1. Verify SHA-256 integrity of every backed-up artifact
        foreach ($manifest['artifacts'] as $art) {
            $path = $backupDir.'/'.basename((string) $art['file']);
            if (! is_file($path)) {
                $this->error("Missing backup artifact: {$art['file']}");

                return self::FAILURE;
            }
            $actualHash = hash_file('sha256', $path);
            if (! hash_equals((string) $art['sha256'], (string) $actualHash)) {
                $this->error("SHA-256 mismatch detected for {$art['file']}");

                return self::FAILURE;
            }
        }

        // 2. Restore SQLite snapshot (if present) into an isolated separate temporary directory and run integrity_check
        $sqliteBackup = $backupDir.'/database.sqlite';
        if (is_file($sqliteBackup)) {
            $sandboxDir = storage_path('app/private/restore_verify_'.now()->format('Ymd_His'));
            File::ensureDirectoryExists($sandboxDir);
            $restoredPath = $sandboxDir.'/restored_test.sqlite';
            File::copy($sqliteBackup, $restoredPath);

            try {
                $pdo = new PDO('sqlite:'.$restoredPath);
                $integrity = (string) $pdo->query('PRAGMA integrity_check')->fetchColumn();
                $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
                $labCount = (int) $pdo->query('SELECT COUNT(*) FROM laboratories')->fetchColumn();
                $pdo = null;

                if (strtolower($integrity) !== 'ok') {
                    $this->error("SQLite PRAGMA integrity_check failed: {$integrity}");

                    return self::FAILURE;
                }

                $this->info("Isolated restore verified: PRAGMA integrity_check=ok | users={$userCount} | laboratories={$labCount}");
            } finally {
                File::deleteDirectory($sandboxDir);
            }
        } else {
            // Verify logical JSON snapshot parses cleanly
            $dump = json_decode((string) File::get($backupDir.'/logical_dump.json'), true);
            if (! is_array($dump)) {
                $this->error('Logical JSON dump could not be parsed.');

                return self::FAILURE;
            }
            $this->info('Logical JSON snapshot SHA-256 and parse integrity verified across '.count($dump).' tables.');
        }

        return self::SUCCESS;
    }
}
