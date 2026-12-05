<?php

namespace ManagerCore\Services\Watchdog\Checks;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use ManagerCore\Services\Ecosystem\EcosystemHealth;
use ManagerCore\Services\Watchdog\WatchdogCheck;

/**
 * Alert when a plugin that announces itself to Manager Core stops doing so.
 *
 * The Watchdog runs as a scheduled command, a fresh process that boots every
 * installed plugin, so a plugin that still announces itself has done so
 * moments before this check reads the table. Silence for hours, with the same
 * build still installed, means the plugin's boot is failing before it gets as
 * far as Manager Core: everything it does through Manager Core has stopped,
 * and on the plugin's own pages that usually looks like nothing at all.
 *
 * Only a plugin that has announced itself can go quiet, so a plugin that never
 * calls Ecosystem::announce() is never reported missing. A different build
 * installed in its place, one from before it announced itself, is not a
 * fault and is left alone. A package that is no longer installed is said once:
 * it was removed, or an update failed part way and took it out, and only the
 * operator knows which.
 */
class PluginQuietCheck implements WatchdogCheck
{
    /** The Watchdog's usual reminder while a plugin stays quiet. */
    private const QUIET_DEDUP_SECONDS = 3600;

    /** Said once; the rows are forgotten by the daily cleanup well inside this. */
    private const GONE_DEDUP_SECONDS = 7 * 86400;

    public function name(): string { return 'plugin_quiet'; }
    public function label(): string { return 'Plugin has gone quiet'; }
    public function description(): string
    {
        return 'Alerts when a plugin that announces itself to Manager Core has not done so for '
            . (EcosystemHealth::QUIET_AFTER_SECONDS / 3600) . ' hours while the same version is still installed, which means '
            . 'its boot is failing before it reaches Manager Core. Says once when such a plugin is no longer installed. A '
            . 'plugin that never announces itself is never reported.';
    }

    public function run(): ?array
    {
        try {
            return $this->buildAlert(app(EcosystemHealth::class)->quietPlugins());
        } catch (\Throwable $e) {
            Log::warning('[MC Watchdog] PluginQuietCheck error: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * @param array<int, array<string, mixed>> $rows from EcosystemHealth::quietPlugins()
     */
    protected function buildAlert(array $rows): ?array
    {
        $quiet = [];
        $gone = [];
        $dedupKeys = [];

        foreach ($rows as $row) {
            if ($row['state'] === 'quiet') {
                $key = 'mc:watchdog:plugin_quiet:' . $row['plugin'];
                if (!Cache::has($key)) {
                    $quiet[] = $row;
                    $dedupKeys[] = ['key' => $key, 'ttl' => self::QUIET_DEDUP_SECONDS];
                }
            } elseif ($row['state'] === 'gone') {
                $key = 'mc:watchdog:plugin_gone:' . $row['plugin'];
                if (!Cache::has($key)) {
                    $gone[] = $row;
                    $dedupKeys[] = ['key' => $key, 'ttl' => self::GONE_DEDUP_SECONDS];
                }
            }
        }

        if (empty($quiet) && empty($gone)) {
            return null;
        }

        $lines = [];
        foreach ($quiet as $row) {
            $version = $row['recorded_version'] !== null ? ' ' . $row['recorded_version'] : '';
            $lines[] = $row['label'] . $version . ' last announced itself ' . $this->ago($row['last_heard_at'])
                . ' and is still installed, so its boot is failing before it reaches Manager Core.';
        }
        foreach ($gone as $row) {
            $lines[] = $row['label'] . ' was last heard from ' . $this->ago($row['last_heard_at'])
                . ' and its package is no longer installed. If you removed it there is nothing to do; if you were updating it, '
                . 'the update did not finish.';
        }

        $message = implode("\n", $lines);
        if (!empty($quiet)) {
            $message .= "\nCheck the SeAT log for errors from "
                . implode(', ', array_map(fn ($row) => $row['label'], $quiet))
                . ' while it boots. Diagnostics > Plugin Connections shows when each kind of process last heard from it.';
        }

        if (!empty($quiet)) {
            $title = count($quiet) === 1 ? $quiet[0]['label'] . ' has gone quiet' : 'Plugins have gone quiet';
        } else {
            $title = count($gone) === 1 ? $gone[0]['label'] . ' is no longer installed' : 'Plugins are no longer installed';
        }

        return [
            'title' => $title,
            'message' => $message,
            'severity' => empty($quiet) ? 'info' : 'warning',
            'context' => array_filter([
                'quiet_plugins' => implode(', ', array_map(fn ($row) => $row['plugin'], $quiet)),
                'gone_plugins' => implode(', ', array_map(fn ($row) => $row['plugin'], $gone)),
                'quiet_after_hours' => EcosystemHealth::QUIET_AFTER_SECONDS / 3600,
            ], fn ($value) => $value !== ''),
            'dedup_keys' => $dedupKeys,
            'embed_url' => $this->buildBridgeUrl(),
        ];
    }

    protected function ago($at): string
    {
        $hours = (int) floor(\Carbon\Carbon::parse($at)->diffInMinutes(\Carbon\Carbon::now()) / 60);

        return $hours < 48 ? "{$hours}h ago" : (int) floor($hours / 24) . ' days ago';
    }

    protected function buildBridgeUrl(): ?string
    {
        try {
            return route('manager-core.bridge.index');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
