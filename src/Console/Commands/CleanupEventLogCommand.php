<?php

namespace ManagerCore\Console\Commands;

use Illuminate\Console\Command;
use ManagerCore\Models\ApiTokenUsage;
use ManagerCore\Models\EventLog;
use ManagerCore\Models\SettingsAudit;
use ManagerCore\Models\WorkerRegistrySnapshot;
use ManagerCore\Services\Ecosystem\Handshakes;

/**
 * Daily cleanup of the append-only forensic tables:
 *   - manager_core_event_log                (events.event_log_retention_days, default 30)
 *   - manager_core_api_token_usage          (api.token_usage_retention_days, default 30)
 *   - manager_core_settings_audit           (settings.audit_retention_days, default 365)
 *   - manager_core_worker_registry_snapshot (esi.worker_snapshot_retention_days, default 7)
 * and the handshakes of plugins no longer installed as they were.
 */
class CleanupEventLogCommand extends Command
{
    /** Rows per delete, so the first run on a table that grew for months doesn't hold one long lock. */
    private const SNAPSHOT_DELETE_CHUNK = 5000;

    protected $signature = 'manager-core:cleanup-events
                            {--days= : Override retention days for events (legacy convenience flag)}';

    protected $description = 'Clean up old event log, API token usage, settings audit and worker snapshot entries';

    public function handle(): int
    {
        $explicitDays = $this->option('days');

        // Events
        $eventDays = $explicitDays ?? config('manager-core.events.event_log_retention_days', 30);
        $eventCount = EventLog::where('created_at', '<', now()->subDays((int) $eventDays))->delete();
        $this->info("[Manager Core] Cleaned up {$eventCount} event_log entries older than {$eventDays} days");

        // L22: API token usage history
        try {
            $tokenUsageDays = config('manager-core.api.token_usage_retention_days', 30);
            $tokenUsageCount = ApiTokenUsage::where('created_at', '<', now()->subDays((int) $tokenUsageDays))->delete();
            $this->info("[Manager Core] Cleaned up {$tokenUsageCount} api_token_usage entries older than {$tokenUsageDays} days");
        } catch (\Throwable $e) {
            $this->warn('[Manager Core] api_token_usage cleanup skipped: ' . $e->getMessage());
        }

        // L14: settings audit log (longer default — these are operator-relevant)
        try {
            $auditDays = config('manager-core.settings.audit_retention_days', 365);
            $auditCount = SettingsAudit::where('created_at', '<', now()->subDays((int) $auditDays))->delete();
            $this->info("[Manager Core] Cleaned up {$auditCount} settings_audit entries older than {$auditDays} days");
        } catch (\Throwable $e) {
            $this->warn('[Manager Core] settings_audit cleanup skipped: ' . $e->getMessage());
        }

        try {
            $snapshotDays = (int) config('manager-core.esi.worker_snapshot_retention_days', 7);
            $snapshotCount = $this->pruneWorkerSnapshots($snapshotDays);
            $this->info("[Manager Core] Cleaned up {$snapshotCount} worker_registry_snapshot entries older than {$snapshotDays} days");
        } catch (\Throwable $e) {
            $this->warn('[Manager Core] worker_registry_snapshot cleanup skipped: ' . $e->getMessage());
        }

        try {
            $forgotten = app(Handshakes::class)->forgetDeparted();
            $this->info("[Manager Core] Forgot {$forgotten} plugin_handshakes rows of plugins no longer installed as they were");
        } catch (\Throwable $e) {
            $this->warn('[Manager Core] plugin_handshakes cleanup skipped: ' . $e->getMessage());
        }

        return Command::SUCCESS;
    }

    /**
     * Snapshots older than the retention, except the newest per job. That one
     * stays however old it is: it is how the Plugin Bridge page and the
     * Watchdog know when a job last ran, and a poll that stopped a fortnight
     * ago must still read as a fortnight, not as never.
     */
    private function pruneWorkerSnapshots(int $days): int
    {
        $keep = WorkerRegistrySnapshot::query()
            ->selectRaw('MAX(id) as id')
            ->groupBy('job_class')
            ->pluck('id')
            ->all();

        $cutoff = now()->subDays(max(1, $days));
        $total = 0;
        do {
            $deleted = WorkerRegistrySnapshot::query()
                ->where('created_at', '<', $cutoff)
                ->whereNotIn('id', $keep)
                ->limit(self::SNAPSHOT_DELETE_CHUNK)
                ->delete();
            $total += $deleted;
        } while ($deleted === self::SNAPSHOT_DELETE_CHUNK);

        return $total;
    }
}
