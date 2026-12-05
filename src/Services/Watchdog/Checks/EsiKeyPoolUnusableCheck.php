<?php

namespace ManagerCore\Services\Watchdog\Checks;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use ManagerCore\Jobs\ESI\PollEsiNotifications;
use ManagerCore\Models\ESI\EsiKeyHolder;
use ManagerCore\Models\WorkerRegistrySnapshot;
use ManagerCore\Services\Watchdog\WatchdogCheck;

/**
 * Alert when the shared key pool cannot poll, on the three counts the
 * failure-ratio check deliberately leaves alone.
 *
 * `esi_fast_poll_failing` compares answers across a pool of three or more and
 * only looks at keys that have been polled at least once. Both exclusions are
 * right for what that check is for: one sick key in a healthy pool is the
 * operator's to fix at their own pace, and a ratio over two keys is noise.
 * They leave three holes, and each one means nothing is being polled at all:
 *
 *   - no key is eligible right now: the pool is empty, every key was turned
 *     off, or every key is inside its auto-recovery suspension
 *   - a pool of one or two where every key is failing, which never reaches
 *     the ratio check's floor
 *   - keys added and never polled, which is what an operator sees after
 *     adding directors to a SeAT whose queue or scheduler is not running
 *
 * Only the first is gated on a plugin having registered a handler: an empty
 * pool on an install where nothing reads notifications is not a fault. The
 * other two are faults whatever is registered, because the keys were added
 * on purpose.
 */
class EsiKeyPoolUnusableCheck implements WatchdogCheck
{
    /** Pool sizes the failure-ratio check skips, so this one covers them. */
    private const SMALL_POOL_MAX = 2;

    /** Grace for a key that was only just added before it counts as never polled. */
    private const NEVER_POLLED_GRACE_MINUTES = 60;

    public function name(): string { return 'esi_key_pool_unusable'; }
    public function label(): string { return 'ESI key pool cannot poll'; }
    public function description(): string
    {
        return 'Alerts when the shared key pool has nothing it can poll: no eligible key while a plugin has handlers '
            . 'registered, a pool of one or two keys with every key failing, or keys added over an hour ago that have never '
            . 'been polled. These are the cases the failure-ratio check skips on purpose, and each one means notification '
            . 'detection has stopped rather than degraded.';
    }

    public function run(): ?array
    {
        try {
            if (!Schema::hasTable('manager_core_esi_key_holders')) {
                return null;
            }

            $enabled = EsiKeyHolder::where('enabled', true)->get(
                ['character_id', 'character_name', 'last_polled_at', 'last_poll_status', 'failure_category', 'suspended_until', 'created_at']
            );
            $total = EsiKeyHolder::count();
            $eligible = EsiKeyHolder::countEligible();
            $handlers = $this->handlersRegistered();

            $findings = [];
            $context = [
                'pool_size' => $enabled->count(),
                'eligible_keys' => $eligible,
                'handlers_registered' => $handlers === null ? 'unknown' : $handlers,
            ];

            // Only when a worker has actually reported handlers. An install
            // where the poll has never run tells us nothing about whether
            // anything is waiting, and the never-polled finding below covers
            // that case from the side the operator can act on.
            if ($eligible === 0 && $handlers !== null && $handlers > 0) {
                $findings[] = $this->describeNoEligible($enabled->count(), $total);
                $context['suspended_keys'] = $enabled
                    ->filter(fn ($key) => $key->suspended_until !== null && Carbon::parse($key->suspended_until)->isFuture())
                    ->count();
            }

            if ($eligible > 0 && $eligible <= self::SMALL_POOL_MAX) {
                $polled = $enabled->filter(fn ($key) => $key->last_polled_at !== null);
                $failing = $polled->filter(fn ($key) => $key->last_poll_status !== null && $key->last_poll_status !== 'success');

                if ($polled->isNotEmpty() && $failing->count() === $polled->count()) {
                    $causes = $failing
                        ->groupBy(fn ($key) => $key->failure_category ?? $key->last_poll_status ?? 'unknown')
                        ->map->count()
                        ->map(fn ($count, $cause) => "{$count}×{$cause}")
                        ->implode(', ');

                    $findings[] = "All {$polled->count()} key(s) in a pool this small are failing ({$causes}), which the "
                        . 'pool-wide ratio check does not cover. Fix them individually on the ESI Key Pool page, or add more '
                        . 'directors so one bad key stops being the whole pool.';
                    $context['failing_count'] = $failing->count();
                    $context['breakdown'] = $causes;
                }
            }

            $neverPolled = $enabled->filter(function ($key) {
                return $key->last_polled_at === null
                    && $key->created_at !== null
                    && Carbon::parse($key->created_at)->addMinutes(self::NEVER_POLLED_GRACE_MINUTES)->isPast();
            });

            if ($neverPolled->isNotEmpty() && $neverPolled->count() === $enabled->count()) {
                $oldest = $neverPolled->sortBy('created_at')->first();
                $findings[] = "Every enabled key has been in the pool since " . Carbon::parse($oldest->created_at)->toDateTimeString()
                    . ' UTC and none has ever been polled. The poll job is not reaching them: check that SeAT\'s scheduler is '
                    . 'running and that a queue worker is alive.';
                $context['oldest_key_added'] = Carbon::parse($oldest->created_at)->toDateTimeString() . ' UTC';
            }

            if (empty($findings)) {
                return null;
            }

            return [
                'title' => 'ESI key pool cannot poll',
                'message' => implode(' ', $findings) . ' See Diagnostics > API Status and the ESI Key Pool page.',
                'severity' => 'warning',
                'context' => $context,
            ];
        } catch (\Throwable $e) {
            Log::warning('[MC Watchdog] EsiKeyPoolUnusableCheck error: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * How the empty pool reads depends on why it is empty, and the fix is
     * different in each case, so the alert says which one it is.
     */
    protected function describeNoEligible(int $enabled, int $total): string
    {
        if ($total === 0) {
            return 'The shared key pool is empty while a plugin is waiting on ESI notifications. Nothing is being polled. '
                . 'Add corporation directors on the ESI Key Pool page.';
        }

        if ($enabled === 0) {
            return "All {$total} key(s) in the pool are turned off while a plugin is waiting on ESI notifications. "
                . 'Nothing is being polled.';
        }

        return "All {$enabled} enabled key(s) are inside their auto-recovery suspension, so there is nothing to poll right "
            . 'now. A whole pool suspended at once usually means expired tokens or a missing notifications scope rather '
            . 'than one bad key.';
    }

    /**
     * How many ESI notification handlers the last poll run saw. The registry
     * lives in each process's memory, so the worker's own snapshot is the only
     * honest answer from here; null when the poll has never reported and we
     * cannot know either way.
     */
    protected function handlersRegistered(): ?int
    {
        if (!Schema::hasTable('manager_core_worker_registry_snapshot')) {
            return null;
        }

        $latest = WorkerRegistrySnapshot::query()
            ->where('job_class', PollEsiNotifications::class)
            ->orderByDesc('id')
            ->first();

        return $latest === null ? null : (int) $latest->handlers_count;
    }
}
