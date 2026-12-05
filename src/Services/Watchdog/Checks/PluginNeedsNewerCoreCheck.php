<?php

namespace ManagerCore\Services\Watchdog\Checks;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use ManagerCore\Services\Ecosystem\EcosystemHealth;
use ManagerCore\Services\Watchdog\WatchdogCheck;

/**
 * Alert when an installed plugin needs a newer Manager Core than this one.
 *
 * Nothing stops this happening, and that is deliberate: no plugin requires
 * Manager Core in Composer, because every one of them has to work without it.
 * The price of that rule is that Composer has no reason to complain when a
 * plugin is updated past the Manager Core beside it. On a Docker install the
 * whole suite tends to move together and the gap closes itself. On a manual
 * install, where one plugin is updated and the rest stay pinned, the gap can
 * sit there for months, and what the operator sees is not an error but a
 * feature that quietly does nothing.
 *
 * A plugin declares the oldest Manager Core it is meant to work with in the
 * `ecosystem.json` it ships. Comparing that against this install's version is
 * the whole check, and it needs nothing else from the plugin. A release that
 * ships no manifest declares nothing and is never reported, which leaves out
 * every release from before the suite started shipping one.
 *
 * Dedup is per (plugin, needed version, installed version) for a day: the
 * condition lasts until someone updates something, and an operator who cannot
 * update today does not need telling every hour. Any change on either side is
 * a different key, so an update that fixes it, or a further update that makes
 * it worse, is reported at once.
 */
class PluginNeedsNewerCoreCheck implements WatchdogCheck
{
    /** One reminder a day per unchanged pairing. */
    private const DEDUP_TTL_SECONDS = 24 * 3600;

    public function name(): string { return 'plugin_needs_newer_core'; }
    public function label(): string { return 'Plugin needs a newer Manager Core'; }
    public function description(): string
    {
        return 'Alerts when an installed plugin declares that it needs a newer Manager Core than the one installed. No '
            . 'plugin requires Manager Core in Composer, so nothing else catches this: it matters most on a manual install '
            . 'where one plugin is updated and the rest stay pinned. Reminds once a day while the versions stay as they are.';
    }

    public function run(): ?array
    {
        try {
            $health = app(EcosystemHealth::class);
            $behind = $health->pluginsNeedingNewerCore();
            if (empty($behind)) {
                return null;
            }

            $core = $health->coreVersion();

            $fresh = [];
            $dedupKeys = [];
            foreach ($behind as $row) {
                $key = 'mc:watchdog:needs_core:' . $row['plugin'] . ':' . $row['requires_core'] . ':' . $core;
                if (Cache::has($key)) {
                    continue;
                }

                $fresh[] = $row;
                $dedupKeys[] = ['key' => $key, 'ttl' => self::DEDUP_TTL_SECONDS];
            }

            if (empty($fresh)) {
                return null;
            }

            $lines = array_map(function (array $row) {
                $version = $row['installed_version'] !== null ? ' ' . $row['installed_version'] : '';

                return '• ' . $row['label'] . $version . ' needs Manager Core ' . $row['requires_core'] . ' or later';
            }, $fresh);

            $count = count($fresh);
            $message = $count === 1
                ? trim(str_replace('•', '', $lines[0])) . ". Manager Core {$core} is installed."
                : "{$count} plugins need a newer Manager Core than the {$core} installed:\n" . implode("\n", $lines);

            $message .= ' Update Manager Core (`mattfalahe/manager-core`)';
            $latest = $health->latestCoreRelease();
            if ($latest !== null) {
                $message .= "; {$latest} is the newest release";
            }
            $message .= '. Until then those plugins work as far as this version lets them, and anything they need from a '
                . 'newer Manager Core does nothing.';

            // On a branch install the VERSION constant is the last release's
            // number while the code is already past it, so the comparison is
            // right on paper and may be wrong in substance. Say so rather than
            // tell someone running the branch to go and update.
            if ($health->coreInstalledFromBranch()) {
                $message .= ' This Manager Core is installed from a branch, so it may already carry what they need even '
                    . 'though it reports ' . $core . '.';
            }

            return [
                'title' => $count === 1 ? 'A plugin needs a newer Manager Core' : 'Plugins need a newer Manager Core',
                'message' => $message,
                'severity' => 'warning',
                'context' => [
                    'behind_count' => $count,
                    'core_version' => $core,
                    'plugins_behind' => implode(', ', array_map(
                        fn (array $row) => $row['plugin'] . ' wants ' . $row['requires_core'],
                        $fresh
                    )),
                ],
                'dedup_keys' => $dedupKeys,
                'embed_url' => $this->buildBridgeUrl(),
            ];
        } catch (\Throwable $e) {
            Log::warning('[MC Watchdog] PluginNeedsNewerCoreCheck error: ' . $e->getMessage());

            return null;
        }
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
