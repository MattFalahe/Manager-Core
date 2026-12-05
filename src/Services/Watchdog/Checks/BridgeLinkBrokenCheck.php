<?php

namespace ManagerCore\Services\Watchdog\Checks;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use ManagerCore\Services\Ecosystem\EcosystemHealth;
use ManagerCore\Services\Watchdog\WatchdogCheck;

/**
 * Alert when a link between installed plugins is broken.
 *
 * A plugin that calls another through the bridge is written to shrug off a
 * null answer, because the other plugin is optional. That is right while the
 * other plugin is absent, and it is exactly what hides a broken link when the
 * other plugin is installed: the caller degrades quietly, the provider never
 * hears it was asked, and neither has any way to tell the operator. Manager
 * Core sits between them, so it can.
 *
 * Read against this process, which has booted every installed plugin, and
 * against the queue worker's last report, since a worker keeps the code it
 * started with. EcosystemHealth::linkFindings() says what counts as broken,
 * and only for a plugin whose installed build announces itself: a release
 * from before the handshake is never reported.
 *
 * A broken link lasts until someone updates or restarts something, so each
 * one is reminded once a day rather than every hour. A new one is reported at
 * once.
 */
class BridgeLinkBrokenCheck implements WatchdogCheck
{
    private const DEDUP_TTL_SECONDS = 24 * 3600;

    /** Past this many the rest are counted, not listed; Diagnostics lists them all. */
    private const MAX_LINES = 8;

    public function name(): string { return 'bridge_link_broken'; }
    public function label(): string { return 'Plugin Bridge link broken'; }
    public function description(): string
    {
        return 'Alerts when a link between installed plugins is broken: a plugin did not register a capability its manifest '
            . 'says it provides, a plugin calls a capability that the installed plugin it names, or Manager Core, does not '
            . 'provide, or the queue worker lacks capabilities the rest of SeAT has because it still runs older code. Only '
            . 'plugins that announce themselves are checked. Each broken link is reminded once a day while it lasts.';
    }

    public function run(): ?array
    {
        try {
            return $this->buildAlert(app(EcosystemHealth::class)->brokenLinks());
        } catch (\Throwable $e) {
            Log::warning('[MC Watchdog] BridgeLinkBrokenCheck error: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * @param array<int, array{kind: string, plugin: string, capability: ?string, key: string, text: string}> $findings
     */
    protected function buildAlert(array $findings): ?array
    {
        $fresh = [];
        $dedupKeys = [];
        foreach ($findings as $finding) {
            $key = 'mc:watchdog:bridge_link:' . md5($finding['key']);
            if (Cache::has($key)) {
                continue;
            }

            $fresh[] = $finding;
            $dedupKeys[] = ['key' => $key, 'ttl' => self::DEDUP_TTL_SECONDS];
        }

        if (empty($fresh)) {
            return null;
        }

        $lines = array_map(fn ($finding) => '• ' . $finding['text'], array_slice($fresh, 0, self::MAX_LINES));
        if (count($fresh) > self::MAX_LINES) {
            $lines[] = '• and ' . (count($fresh) - self::MAX_LINES) . ' more.';
        }

        $kinds = array_unique(array_column($fresh, 'kind'));
        $fixes = [];
        if (array_intersect($kinds, ['declared_missing', 'none_registered', 'stored_gone'])) {
            $fixes[] = 'A plugin that did not register what it provides failed part of its boot: check the SeAT log for its errors.';
        }
        if (in_array('call_unserved', $kinds, true)) {
            $fixes[] = 'A call nothing answers means the two plugins are out of step: update the one being called.';
        }
        if (in_array('core_call_unserved', $kinds, true)) {
            $fixes[] = 'Update Manager Core.';
        }
        if (in_array('worker_missing', $kinds, true)) {
            $fixes[] = 'Restart the queue worker so it loads the installed code.';
        }

        return [
            'title' => count($fresh) === 1 ? 'A Plugin Bridge link is broken' : 'Plugin Bridge links are broken',
            'message' => implode("\n", $lines) . "\n" . implode(' ', $fixes)
                . ' Diagnostics > Plugin Connections lists every link.',
            'severity' => 'warning',
            'context' => [
                'broken_links' => count($fresh),
                'plugins_affected' => implode(', ', array_values(array_unique(array_column($fresh, 'plugin')))),
            ],
            'dedup_keys' => $dedupKeys,
            'embed_url' => $this->buildDiagnosticUrl(),
        ];
    }

    protected function buildDiagnosticUrl(): ?string
    {
        try {
            return route('manager-core.diagnostic.index');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
