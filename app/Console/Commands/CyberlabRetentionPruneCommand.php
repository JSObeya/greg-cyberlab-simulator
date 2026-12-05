<?php

namespace App\Console\Commands;

use App\Models\Portfolio\PortfolioEvidenceRecord;
use App\Models\SystemSetting;
use App\Services\AuditService;
use Illuminate\Console\Command;

class CyberlabRetentionPruneCommand extends Command
{
    protected $signature = 'cyberlab:prune-retention {--days= : Override retention days} {--dry-run : Preview records eligible for audited archival/deletion without mutating data}';

    protected $description = 'Apply configurable data-retention policy with mandatory audit logging (never deletes approved evidence).';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: SystemSetting::getValue('data_retention_days', '365'));
        $days = max(30, $days);
        $cutoff = now()->subDays($days);
        $dryRun = (bool) $this->option('dry-run');

        // Only rejected, non-approved evidence older than retention window is eligible; approved records are preserved!
        $eligible = PortfolioEvidenceRecord::where('assessment_status', 'rejected')
            ->where('submitted_at', '<', $cutoff)
            ->get();

        if ($dryRun) {
            $this->info("[DRY-RUN] Retention window: {$days} days (cutoff {$cutoff->toDateString()}). Eligible rejected evidence records: {$eligible->count()}.");

            return self::SUCCESS;
        }

        $deletedUids = [];
        foreach ($eligible as $rec) {
            $deletedUids[] = $rec->evidence_uid;
            $rec->delete();
        }

        AuditService::record('system.retention.pruned', 'PortfolioEvidenceRecord', null, [
            'retention_days' => $days,
            'deleted_count' => count($deletedUids),
            'deleted_uids' => $deletedUids,
        ]);

        $this->info('Audited retention prune completed: deleted '.count($deletedUids)." rejected evidence record(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
