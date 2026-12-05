<?php

namespace ManagerCore\Services\Watchdog\Checks;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use ManagerCore\Jobs\ESI\PollEsiNotifications;
use ManagerCore\Models\WorkerRegistrySnapshot;
use ManagerCore\Services\Watchdog\WatchdogCheck;

/**
 * Alert when the ESI fast-poll has stopped running at all.
 *
 * `esi_fast_poll_failing` watches the key pool's answers, so it says nothing
 * when the poll is not happening: no run, no failures to count. A stopped
 * poll is the worse of the two, because every plugin that reads notifications
 * through Manager Core silently drops to SeAT's own 20 to 30 minute refresh
 * and nothing on any page says so.
 *
 * What makes this measurable: PollEsiNotifications writes a registry snapshot
 * at the top of handle(), before every early return, so on a working install
 * there is a row every cron tick whether or not there was anything to poll.
 * A snapshot that has stopped arriving means the scheduler, the queue or the
 * job itself stopped, which is one of:
 *
 *   - SeAT's scheduler is not running (no schedule:run)
 *   - the queue has no worker, or the worker is wedged on another job
 *   - the schedule row for manager-core:poll-esi-notifications was removed
 *   - the job is failing before its first statement (check failed_jobs)
 *
 * The threshold is read from the job's own interval constant, so changing the
 * cron and the constant together moves this with them.
 */
class EsiFastPollQuietCheck implements WatchdogCheck
{
    /** Missed runs before this is worth an operator's attention. */
    private const WARN_AFTER_RUNS = 7;

    /** Never warn sooner than this, whatever the interval works out to. */
    private const WARN_FLOOR_MINUTES = 15;

    /** An hour of silence is no longer a blip. */
    private const CRITICAL_AFTER_MINUTES = 60;

    public function name(): string { return 'esi_fast_poll_quiet'; }
    public function label(): string { return 'ESI fast-poll has gone quiet'; }
    public function description(): string
    {
        return 'Alerts when the ESI notification fast-poll stops reporting in. The poll job records a snapshot every run, '
            . 'so silence for more than ' . self::WARN_FLOOR_MINUTES . ' minutes means the scheduler, the queue or the job '
            . 'itself has stopped, and every plugin reading notifications through Manager Core has dropped to SeAT\'s own '
            . 'slower refresh. Stays quiet until the poll has reported at least once.';
    }

    public function run(): ?array
    {
        try {
            if (!Schema::hasTable('manager_core_worker_registry_snapshot')) {
                return null;
            }

            $latest = WorkerRegistrySnapshot::query()
                ->where('job_class', PollEsiNotifications::class)
                ->orderByDesc('id')
                ->first();

            // Nothing to measure against on an install where the poll has
            // never reported. Saying "it has been quiet forever" would fire on
            // an install that is 30 seconds old. The key pool check covers the
            // never-ran case from the side that matters: keys added and never
            // polled.
            if ($latest === null || $latest->created_at === null) {
                return null;
            }

            $ageMinutes = (int) floor(Carbon::parse($latest->created_at)->diffInSeconds(Carbon::now()) / 60);
            $intervalMinutes = max(1, (int) round(PollEsiNotifications::SCHEDULE_INTERVAL_SECONDS / 60));
            $threshold = max(self::WARN_FLOOR_MINUTES, $intervalMinutes * self::WARN_AFTER_RUNS);

            if ($ageMinutes < $threshold) {
                return null;
            }

            $plugins = is_array($latest->plugins_seen) ? $latest->plugins_seen : [];
            $critical = $ageMinutes >= self::CRITICAL_AFTER_MINUTES;

            $waiting = empty($plugins)
                ? 'No plugin had registered a handler on that run, so nothing is waiting on it right now.'
                : 'Waiting on it: ' . implode(', ', $plugins) . '.';

            return [
                'title' => 'ESI fast-poll has gone quiet',
                'message' => "The fast-poll last reported in {$ageMinutes}min ago. It runs every {$intervalMinutes}min, so that is "
                    . (int) floor($ageMinutes / $intervalMinutes) . " missed run(s). {$waiting} Notification detection is down to SeAT's "
                    . 'own refresh meanwhile. Check that the scheduler is running and that a queue worker is alive, then the failed '
                    . 'jobs table. See Diagnostics > API Status for the pool, and Plugin Bridge for the last worker snapshot.',
                'severity' => $critical ? 'critical' : 'warning',
                'context' => [
                    'snapshot_age_min' => $ageMinutes,
                    'poll_interval_min' => $intervalMinutes,
                    'threshold_min' => $threshold,
                    'last_poll_report_at' => Carbon::parse($latest->created_at)->toDateTimeString() . ' UTC',
                    'handlers_registered' => (int) $latest->handlers_count,
                    'plugins_waiting' => empty($plugins) ? 'none' : implode(', ', $plugins),
                ],
            ];
        } catch (\Throwable $e) {
            Log::warning('[MC Watchdog] EsiFastPollQuietCheck error: ' . $e->getMessage());

            return null;
        }
    }
}
