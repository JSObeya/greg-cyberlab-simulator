<?php

namespace App\Console\Commands;

use App\Services\AuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class CyberlabBackupCommand extends Command
{
    protected $signature = 'cyberlab:backup {--label=manual : Short label for this backup snapshot}';

    protected $description = 'Create an offline, SHA-256 verified backup of the database and private training artifacts.';

    public function handle(): int
    {
        $label = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $this->option('label')) ?: 'manual';
        $timestamp = now()->format('Ymd_His').'_'.$label;
        $backupDir = storage_path('app/private/backups/'.$timestamp);
        File::ensureDirectoryExists($backupDir);

        $artifacts = [];
        $driver = (string) config('database.default');

        // 1. Physical SQLite file copy when using file-backed SQLite
        $sqlitePath = (string) config('database.connections.sqlite.database');
        if ($driver === 'sqlite' && $sqlitePath !== ':memory:' && is_file($sqlitePath)) {
            $destDb = $backupDir.'/database.sqlite';
            File::copy($sqlitePath, $destDb);
            $artifacts[] = [
                'file' => 'database.sqlite',
                'type' => 'sqlite_binary',
                'bytes' => filesize($destDb),
                'sha256' => hash_file('sha256', $destDb),
            ];
        }

        // 2. Portable JSON logical export of critical authoritative tables (works on MySQL 8 & SQLite :memory:)
        $coreTables = [
            'roles', 'users', 'trainees', 'instructors', 'courses', 'cohorts', 'enrolments',
            'laboratories', 'lab_sessions', 'assessment_results', 'examinations', 'exam_attempts',
            'exam_results', 'soc_scenarios', 'soc_assessments', 'ctf_challenges', 'ctf_solves',
            'portfolio_evidence_records', 'system_settings', 'activity_audit_logs',
        ];
        $logicalDump = [];
        foreach ($coreTables as $table) {
            if (Schema::hasTable($table)) {
                $logicalDump[$table] = DB::table($table)->get()->map(fn ($r) => (array) $r)->all();
            }
        }
        $dumpPath = $backupDir.'/logical_dump.json';
        File::put($dumpPath, (string) json_encode($logicalDump, JSON_PRETTY_PRINT));
        $artifacts[] = [
            'file' => 'logical_dump.json',
            'type' => 'logical_json_snapshot',
            'bytes' => filesize($dumpPath),
            'sha256' => hash_file('sha256', $dumpPath),
            'table_counts' => array_map('count', $logicalDump),
        ];

        $manifest = [
            'created_at' => now()->toIso8601String(),
            'backup_id' => $timestamp,
            'database_driver' => $driver,
            'app_env' => app()->environment(),
            'artifacts' => $artifacts,
        ];
        File::put($backupDir.'/manifest.json', (string) json_encode($manifest, JSON_PRETTY_PRINT));

        AuditService::record('system.backup.created', 'Backup', null, [
            'backup_id' => $timestamp,
            'artifact_count' => count($artifacts),
        ]);

        $this->info("Backup created cleanly at: {$backupDir}");

        return self::SUCCESS;
    }
}
