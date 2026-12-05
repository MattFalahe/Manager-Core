<?php

namespace ManagerCore\Services\Ecosystem;

use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use ManagerCore\ManagerCore;
use ManagerCore\Models\PluginHandshake;
use ManagerCore\Models\PluginRegistry;
use ManagerCore\Services\EcosystemVersionChecker;
use ManagerCore\Services\PluginBridge;

/**
 * What the ecosystem looks like from Manager Core's seat: which plugins are
 * installed, what each of them needs of Manager Core, whether this install
 * satisfies it, who has gone quiet, and which links between plugins are
 * broken.
 *
 * This is the one place those questions are answered. The Watchdog checks
 * and the Diagnostics page both read it, so an alert and the page an operator
 * opens after reading the alert cannot disagree with each other.
 *
 * Scope: Manager Core reports the wiring between plugins, which is the part
 * no single plugin can see. A plugin's own configuration and its own data are
 * the plugin's to report.
 *
 * The decisions themselves (classifyQuiet, linkFindings) take plain arrays
 * and touch nothing, so they can be tested without SeAT. The methods around
 * them only gather what they need.
 */
class EcosystemHealth
{
    /** A plugin that announced itself and has said nothing for this long has stopped booting. */
    public const QUIET_AFTER_SECONDS = 2 * 3600;

    /** A plugin that was removed or replaced is forgotten once it has been silent this long. */
    public const FORGET_AFTER_SECONDS = 12 * 3600;

    /** One whose package was never known can't be checked, so it is given longer before it is forgotten. */
    public const FORGET_UNVERIFIED_AFTER_SECONDS = 7 * 86400;

    /** The queue worker's view counts only while it is this fresh; older and the worker may not be running at all. */
    public const WORKER_VIEW_FRESH_SECONDS = 30 * 60;

    public function __construct(
        protected PluginManifest $manifests,
        protected EcosystemVersionChecker $versions
    ) {
    }

    /** The Manager Core version this code claims to be. */
    public function coreVersion(): string
    {
        return defined('\\ManagerCore\\ManagerCore::VERSION') ? ManagerCore::VERSION : '0.0.0';
    }

    /**
     * One row per installed plugin that says which Manager Core it needs.
     *
     * A plugin with no manifest, or whose manifest declares no minimum, gets
     * a row with `requires_core => null` and is never counted as a problem.
     * Nothing here guesses on a plugin's behalf.
     *
     * @return array<int, array{
     *     plugin: string, label: string, package: string, installed_version: ?string,
     *     relation: ?string, requires_core: ?string, satisfied: ?bool
     * }>
     */
    public function versionRequirements(): array
    {
        $core = $this->coreVersion();

        $rows = [];
        foreach ($this->installedPlugins() as $key => $plugin) {
            $requirement = $this->manifests->coreRequirement($plugin['package']);
            $minimum = $requirement['minimum'];

            $rows[] = [
                'plugin' => $key,
                'label' => $plugin['label'],
                'package' => $plugin['package'],
                'installed_version' => $plugin['version'],
                'relation' => $requirement['relation'],
                'requires_core' => $minimum,
                'satisfied' => $minimum === null ? null : version_compare($core, $minimum, '>='),
            ];
        }

        return $rows;
    }

    /**
     * The installed plugins this Manager Core is too old for.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pluginsNeedingNewerCore(): array
    {
        return array_values(array_filter(
            $this->versionRequirements(),
            fn (array $row) => $row['satisfied'] === false
        ));
    }

    /**
     * True when Manager Core itself was installed from a branch rather than a
     * tag.
     *
     * It matters for anything comparing against the VERSION constant: on a
     * branch install that constant is the last release's number while the
     * code is already past it, so a plugin written against unreleased work
     * can declare a minimum this install satisfies in substance but not on
     * paper. Said out loud rather than papered over.
     */
    public function coreInstalledFromBranch(): bool
    {
        try {
            return (bool) ($this->versions->getStatusForManagerCore()['is_dev_branch'] ?? false);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** The newest Manager Core on Packagist, when Packagist answered. */
    public function latestCoreRelease(): ?string
    {
        try {
            $latest = $this->versions->getStatusForManagerCore()['latest'] ?? null;

            return is_string($latest) && $latest !== '' ? $latest : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Every installed plugin Manager Core can name, keyed by the key it
     * registers under: each SeAT plugin Composer installed, plus each suite
     * plugin whose class loads, which covers a plugin Composer files under
     * another package type.
     *
     * @return array<string, array{package: string, version: ?string, label: string, manifest: ?array}>
     */
    public function installedPlugins(): array
    {
        $roster = (array) config('manager-core.bridge.compatible_plugins', []);

        $plugins = [];
        foreach ($this->manifests->installedPlugins() as $package => $version) {
            $key = $this->manifests->pluginKey($package) ?? $this->keyFromPackage($package);
            $plugins[$key] = [
                'package' => $package,
                'version' => $version,
                'label' => $this->labelFor($key, $package, $roster),
                'manifest' => $this->manifests->forPackage($package),
            ];
        }

        foreach (PluginBridge::suitePlugins() as $key => $entry) {
            $key = (string) $key;
            $package = (string) ($entry['package'] ?? '');
            if (isset($plugins[$key]) || $package === '' || empty($entry['class']) || !class_exists((string) $entry['class'])) {
                continue;
            }

            $plugins[$key] = [
                'package' => $package,
                'version' => $this->manifests->installedVersion($package),
                'label' => $this->labelFor($key, $package, $roster),
                'manifest' => $this->manifests->forPackage($package),
            ];
        }

        ksort($plugins);

        return $plugins;
    }

    /**
     * Every handshake row, newest first, grouped by plugin.
     *
     * @return array<string, array<int, PluginHandshake>>
     */
    public function handshakes(): array
    {
        if (!$this->handshakeTableExists()) {
            return [];
        }

        return PluginHandshake::query()
            ->orderByDesc('last_seen_at')
            ->get()
            ->groupBy('plugin_name')
            ->map(fn ($rows) => $rows->all())
            ->all();
    }

    /**
     * Plugins that announced themselves and have since gone silent.
     *
     * @return array<int, array<string, mixed>> see classifyQuiet()
     */
    public function quietPlugins(?Carbon $now = null): array
    {
        $announced = [];
        foreach ($this->handshakes() as $plugin => $rows) {
            $own = array_values(array_filter($rows, fn ($row) => $row->source === PluginHandshake::SOURCE_PLUGIN));
            if (empty($own)) {
                continue;
            }

            // Rows are newest first.
            $announced[$plugin] = [
                'last_heard_at' => $own[0]->last_seen_at,
                'contexts' => array_values(array_unique(array_map(fn ($row) => (string) $row->context, $own))),
                'package' => $own[0]->package,
                'package_version' => $own[0]->package_version,
                'plugin_version' => $own[0]->plugin_version,
            ];
        }

        if (empty($announced)) {
            return [];
        }

        $installed = [];
        foreach ($announced as $plugin => $row) {
            if (is_string($row['package']) && $row['package'] !== '') {
                $installed[$row['package']] = $this->manifests->installedVersion($row['package']);
            }
        }

        $labels = [];
        $roster = (array) config('manager-core.bridge.compatible_plugins', []);
        foreach ($announced as $plugin => $row) {
            $labels[$plugin] = $this->labelFor($plugin, (string) ($row['package'] ?? $plugin), $roster);
        }

        return static::classifyQuiet($announced, $installed, $labels, $now ?? Carbon::now(), self::QUIET_AFTER_SECONDS);
    }

    /**
     * Which announced plugins have been silent too long, and why.
     *
     * - `gone`: its package is no longer installed. It was removed, or an
     *   update failed part way and took it out.
     * - `replaced`: a different build of it is installed now, one that does
     *   not announce itself (a rollback to a version from before the
     *   handshake, say). Not a fault, so never alerted.
     * - `quiet`: the same build is still installed and has stopped speaking,
     *   so its boot is failing before it reaches Manager Core.
     * - `unverified`: Manager Core never learned its package, so it cannot
     *   tell quiet from gone. Shown in Diagnostics, never alerted: nothing
     *   here reports on a guess.
     *
     * @param array<string, array{last_heard_at: mixed, contexts: string[], package: ?string, package_version: ?string, plugin_version: ?string}> $announced
     * @param array<string, ?string> $installed package => version installed now, null when it is not installed
     * @param array<string, string> $labels
     * @return array<int, array{plugin: string, label: string, state: string, last_heard_at: Carbon, contexts: string[],
     *     package: ?string, recorded_version: ?string, installed_version: ?string}>
     */
    public static function classifyQuiet(array $announced, array $installed, array $labels, Carbon $now, int $quietAfter): array
    {
        $quiet = [];
        foreach ($announced as $plugin => $row) {
            if ($row['last_heard_at'] === null) {
                continue;
            }

            $lastHeard = Carbon::parse($row['last_heard_at']);
            if ($lastHeard->gt($now->copy()->subSeconds($quietAfter))) {
                continue;
            }

            $package = $row['package'] ?? null;
            $known = is_string($package) && $package !== '' && array_key_exists($package, $installed);
            $installedVersion = $known ? $installed[$package] : null;

            if (!$known) {
                $state = 'unverified';
            } elseif ($installedVersion === null) {
                $state = 'gone';
            } elseif ($installedVersion !== null && ($row['package_version'] ?? null) !== null
                && $installedVersion !== $row['package_version']) {
                $state = 'replaced';
            } else {
                $state = 'quiet';
            }

            $quiet[] = [
                'plugin' => (string) $plugin,
                'label' => $labels[$plugin] ?? (string) $plugin,
                'state' => $state,
                'last_heard_at' => $lastHeard,
                'contexts' => $row['contexts'] ?? [],
                'package' => $package,
                'recorded_version' => $row['plugin_version'] ?? $row['package_version'] ?? null,
                'installed_version' => $installedVersion,
            ];
        }

        return $quiet;
    }

    /**
     * Every broken link between installed plugins, as seen from this process
     * and from the queue worker.
     *
     * This process has booted every installed plugin, so its in-memory
     * registry is the live answer to "what does each plugin provide right
     * now". In the Watchdog that is a scheduled command started moments ago;
     * on the Diagnostics page it is the page load. The same boot is when each
     * plugin announces itself, which is what decides who is checked.
     *
     * @return array<int, array<string, mixed>> see linkFindings()
     */
    public function brokenLinks(?Carbon $now = null): array
    {
        $now = $now ?? Carbon::now();
        $installed = $this->installedPlugins();
        $live = app(PluginBridge::class)->registeredCapabilityNames();
        $announced = app(Handshakes::class)->announcedInThisProcess();

        $stored = [];
        try {
            foreach (PluginRegistry::query()->get(['plugin_name', 'capabilities']) as $row) {
                $stored[(string) $row->plugin_name] = is_array($row->capabilities) ? $row->capabilities : [];
            }
        } catch (\Throwable $e) {
            $stored = [];
        }

        return static::linkFindings($installed, $live, $stored, $this->workerView($now), $this->coreVersion(), $announced);
    }

    /**
     * What the queue worker had registered, per plugin, when it last ran a
     * job, if that was recent enough to stand for the worker running now.
     *
     * @return array<string, array{capabilities: string[], version: ?string, seen_at: Carbon}>
     */
    public function workerView(?Carbon $now = null): array
    {
        if (!$this->handshakeTableExists()) {
            return [];
        }

        $cutoff = ($now ?? Carbon::now())->copy()->subSeconds(self::WORKER_VIEW_FRESH_SECONDS);

        $view = [];
        $rows = PluginHandshake::query()
            ->where('source', PluginHandshake::SOURCE_CORE)
            ->where('context', PluginHandshake::CONTEXT_QUEUE)
            ->where('last_seen_at', '>=', $cutoff)
            ->get();

        foreach ($rows as $row) {
            $view[(string) $row->plugin_name] = [
                'capabilities' => is_array($row->capabilities) ? $row->capabilities : [],
                'version' => $row->package_version,
                'seen_at' => Carbon::parse($row->last_seen_at),
            ];
        }

        return $view;
    }

    /**
     * The broken links, worked out from plain arrays.
     *
     * - `declared_missing`: a plugin's manifest says it provides a capability
     *   and the plugin did not register it. `none_registered` is the same
     *   with nothing registered at all, which reads better as one line.
     * - `stored_gone`: a plugin with no manifest registered capabilities
     *   before and none now.
     * - `core_call_unserved`: a plugin calls a Manager Core capability this
     *   Manager Core does not have.
     * - `call_unserved`: a plugin calls a capability on another installed
     *   plugin that does not provide it. A call to a plugin that is not
     *   installed is optional by design and never reported.
     * - `worker_missing`: this process has a capability the queue worker has
     *   not got, usually because the worker still runs code from before an
     *   update.
     *
     * A capability a plugin provides only while another plugin is installed
     * (`when_installed`) is expected only when that one is.
     *
     * Only a plugin in $announced is held to these rules, as the one that
     * falls short or as the caller. A release from before the handshake
     * never said what it provides or calls, and is not reported against a
     * standard it was not written to. A plugin that announces itself still
     * hears about a call to one that does not: that is the caller's link,
     * and updating the other plugin mends it. Null holds every plugin to
     * them.
     *
     * @param array<string, array{package: string, version: ?string, label: string, manifest: ?array}> $installed
     * @param array<string, string[]> $live plugin => capabilities registered in this process
     * @param array<string, string[]> $stored plugin => capabilities on its registry row
     * @param array<string, array{capabilities: string[], version: ?string, seen_at: Carbon}> $worker
     * @param string[]|null $announced plugins whose installed build announced itself
     * @return array<int, array{kind: string, plugin: string, capability: ?string, key: string, text: string}>
     */
    public static function linkFindings(
        array $installed,
        array $live,
        array $stored,
        array $worker,
        string $coreVersion,
        ?array $announced = null
    ): array {
        $held = fn (string $key): bool => $announced === null || in_array($key, $announced, true);

        $findings = [];
        $missing = []; // "plugin:capability" => index in $findings, so a caller is named on the line already there

        $name = function (string $key) use ($installed): string {
            $plugin = $installed[$key] ?? null;
            if ($plugin === null) {
                return $key;
            }

            return $plugin['label'] . ($plugin['version'] !== null ? ' ' . $plugin['version'] : '');
        };

        foreach ($installed as $key => $plugin) {
            if (!$held((string) $key)) {
                continue;
            }

            $manifest = is_array($plugin['manifest'] ?? null) ? $plugin['manifest'] : null;
            $have = $live[$key] ?? [];

            if ($manifest === null) {
                if (empty($have) && !empty($stored[$key])) {
                    $findings[] = [
                        'kind' => 'stored_gone',
                        'plugin' => $key,
                        'capability' => null,
                        'key' => "stored_gone:{$key}",
                        'text' => $name($key) . ' registered ' . count($stored[$key]) . ' capabilit'
                            . (count($stored[$key]) === 1 ? 'y' : 'ies') . ' before and none now.',
                    ];
                }
                continue;
            }

            $expected = self::stringList($manifest['capabilities']['provides'] ?? []);
            foreach ((array) ($manifest['when_installed'] ?? []) as $other => $extra) {
                if (isset($installed[(string) $other]) && is_array($extra)) {
                    $expected = array_merge($expected, self::stringList($extra['provides'] ?? []));
                }
            }
            $expected = array_values(array_unique($expected));

            $absent = array_values(array_diff($expected, $have));
            if (empty($absent)) {
                continue;
            }

            if (empty($have)) {
                $findings[] = [
                    'kind' => 'none_registered',
                    'plugin' => $key,
                    'capability' => null,
                    'key' => "none_registered:{$key}",
                    'text' => $name($key) . ' registered none of the ' . count($expected) . ' capabilities its manifest says it '
                        . 'provides, so its link to Manager Core did not start.',
                ];
                foreach ($absent as $capability) {
                    $missing["{$key}:{$capability}"] = array_key_last($findings);
                }
                continue;
            }

            foreach ($absent as $capability) {
                $findings[] = [
                    'kind' => 'declared_missing',
                    'plugin' => $key,
                    'capability' => $capability,
                    'key' => "declared_missing:{$key}:{$capability}",
                    'text' => $name($key) . " did not register {$capability}, which its manifest says it provides.",
                ];
                $missing["{$key}:{$capability}"] = array_key_last($findings);
            }
        }

        $callers = []; // index in $findings => caller names already added
        foreach ($installed as $key => $plugin) {
            $manifest = is_array($plugin['manifest'] ?? null) ? $plugin['manifest'] : null;
            if ($manifest === null || !$held((string) $key)) {
                continue;
            }

            foreach (self::stringList($manifest['capabilities']['calls'] ?? []) as $call) {
                if (!str_contains($call, ':')) {
                    continue;
                }
                [$target, $capability] = explode(':', $call, 2);
                if ($target === '*' || $capability === '' || $target === $key) {
                    continue;
                }

                if ($target === PluginBridge::SELF_KEY) {
                    if (!in_array($capability, $live[$target] ?? [], true)) {
                        $findings[] = [
                            'kind' => 'core_call_unserved',
                            'plugin' => $key,
                            'capability' => $capability,
                            'key' => "core_call_unserved:{$key}:{$capability}",
                            'text' => $name($key) . " calls Manager Core's {$capability}, which Manager Core {$coreVersion} "
                                . 'does not provide.',
                        ];
                    }
                    continue;
                }

                if (!isset($installed[$target]) || in_array($capability, $live[$target] ?? [], true)) {
                    continue;
                }

                if (isset($missing["{$target}:{$capability}"])) {
                    $index = $missing["{$target}:{$capability}"];
                    if (!in_array($key, $callers[$index] ?? [], true)) {
                        $callers[$index][] = $key;
                    }
                    continue;
                }

                $findings[] = [
                    'kind' => 'call_unserved',
                    'plugin' => $key,
                    'capability' => $capability,
                    'key' => "call_unserved:{$key}:{$target}:{$capability}",
                    'text' => $name($key) . " calls {$capability} on " . $name($target) . ', which does not provide it.',
                ];
            }
        }

        foreach ($callers as $index => $keys) {
            $labels = array_map(fn ($key) => $installed[$key]['label'] ?? $key, $keys);
            $findings[$index]['text'] .= ' Called by ' . implode(', ', $labels) . '.';
        }

        foreach ($worker as $key => $seen) {
            if (!$held((string) $key)) {
                continue;
            }

            $absent = array_values(array_diff($live[$key] ?? [], $seen['capabilities'] ?? []));
            if (empty($absent)) {
                continue;
            }

            $label = $installed[$key]['label'] ?? $key;
            $installedVersion = $installed[$key]['version'] ?? null;
            $workerVersion = $seen['version'] ?? null;

            $why = $workerVersion !== null && $installedVersion !== null && $workerVersion !== $installedVersion
                ? " It still runs {$label} {$workerVersion}; {$installedVersion} is installed."
                : '';

            sort($absent);
            $findings[] = [
                'kind' => 'worker_missing',
                'plugin' => (string) $key,
                'capability' => null,
                'key' => 'worker_missing:' . $key . ':' . md5(implode(',', $absent)),
                'text' => "The queue worker has not got {$label}'s " . implode(', ', $absent) . '.' . $why,
            ];
        }

        return $findings;
    }

    /**
     * A plugin's display name: what the roster calls it, else its own key,
     * else the package's own name tidied up.
     *
     * @param array<string, array<string, mixed>> $roster
     */
    protected function labelFor(string $key, string $package, array $roster): string
    {
        $name = $roster[$key]['name'] ?? null;
        if (is_string($name) && trim($name) !== '') {
            return trim($name);
        }

        return ucwords(str_replace('-', ' ', $this->keyFromPackage($package)));
    }

    protected function keyFromPackage(string $package): string
    {
        $parts = explode('/', $package);

        return (string) end($parts);
    }

    protected function handshakeTableExists(): bool
    {
        try {
            return Schema::hasTable('manager_core_plugin_handshakes');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** @return string[] */
    private static function stringList($value): array
    {
        return array_values(array_filter(
            is_array($value) ? $value : [],
            fn ($item) => is_string($item) && $item !== ''
        ));
    }
}
