<?php

namespace ManagerCore\Services\Ecosystem;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use ManagerCore\Models\PluginHandshake;
use ManagerCore\Services\PluginBridge;

/**
 * Records who has been heard from, where, and running what.
 *
 * Two writers share the table. A plugin speaks for itself through
 * Ecosystem::announce(), in every kind of process it boots in. Manager Core
 * speaks for the queue worker: a worker boots once and keeps the code and the
 * capabilities it started with until someone restarts it, so the only honest
 * account of what it can do comes from inside it, while it runs jobs. That is
 * what observeWorker() records, for every plugin, with no change needed in
 * any of them.
 *
 * Every process boots every plugin, so without a throttle this would be a
 * write per plugin per page load. A row is written at most once per
 * WRITE_INTERVAL_SECONDS per plugin, process kind and writer, and at once
 * when what it reports has changed, so an update shows up the moment it
 * lands.
 */
class Handshakes
{
    public const WRITE_INTERVAL_SECONDS = 300;

    /** Plugin keys end up in cache keys and on pages; same rule registerSelf() applies. */
    private const KEY_PATTERN = '/^[a-z0-9][a-z0-9_.-]*$/i';

    private const STATE_PREFIX = 'mc:ecosystem_handshakes:';

    /** @var array<string, array{version?: string, requires_core?: string}> */
    protected array $pending = [];

    /** @var array<string, true> every plugin that called announce() in this process */
    protected array $announcedHere = [];

    protected bool $flushScheduled = false;

    /** When this process last recorded the worker's view, so a busy worker checks a clock, not the cache. */
    protected ?int $workerObservedAt = null;

    /** @var array<string, ?string>|null plugin key => Composer package, resolved once per process */
    protected ?array $packages = null;

    public function __construct(protected PluginManifest $manifests)
    {
    }

    /**
     * @param array{version?: string, requires_core?: string} $details
     */
    public function announce(string $plugin, array $details = []): void
    {
        $plugin = trim($plugin);
        if ($plugin === '' || strlen($plugin) > 100 || !preg_match(self::KEY_PATTERN, $plugin)) {
            Log::warning('[Manager Core] Ecosystem::announce() ignored an invalid plugin key', ['plugin' => $plugin]);

            return;
        }

        $this->announcedHere[$plugin] = true;
        $this->pending[$plugin] = $this->cleanDetails($details);
        $this->scheduleFlush();
    }

    /**
     * The plugins whose installed build announced itself in this process.
     *
     * Only these are held to the ecosystem checks. A build that announces
     * itself was written knowing what they look for; a release from before
     * the handshake was not, so it is never reported for falling short of
     * them. Read in-process rather than from the table, so a plugin rolled
     * back to such a release drops out at once.
     *
     * @return string[]
     */
    public function announcedInThisProcess(): array
    {
        $plugins = array_map('strval', array_keys($this->announcedHere));
        sort($plugins);

        return $plugins;
    }

    /**
     * Record the queue worker's view of every plugin. Called before each job
     * a worker runs, and does nothing anywhere else.
     */
    public function observeWorker(): void
    {
        if (static::currentContext() !== PluginHandshake::CONTEXT_QUEUE) {
            return;
        }

        $now = time();
        if ($this->workerObservedAt !== null && $now - $this->workerObservedAt < self::WRITE_INTERVAL_SECONDS) {
            return;
        }
        $this->workerObservedAt = $now;

        $rows = [];
        foreach ($this->pluginsInThisProcess() as $plugin) {
            $rows[] = $this->describe($plugin, [], PluginHandshake::CONTEXT_QUEUE, PluginHandshake::SOURCE_CORE);
        }

        $this->write($rows, PluginHandshake::CONTEXT_QUEUE, PluginHandshake::SOURCE_CORE);
    }

    /**
     * Drop the rows of plugins that are no longer installed as they were:
     * removed, or replaced by a different build. A plugin still installed at
     * the version it last reported keeps its rows however long it has been
     * silent, because that silence is what plugin_quiet reports.
     *
     * @return int rows deleted
     */
    public function forgetDeparted(?Carbon $now = null): int
    {
        $now = $now ?? Carbon::now();
        $cutoff = $now->copy()->subSeconds(EcosystemHealth::FORGET_AFTER_SECONDS);
        $unverifiedCutoff = $now->copy()->subSeconds(EcosystemHealth::FORGET_UNVERIFIED_AFTER_SECONDS);

        $ids = [];
        foreach (PluginHandshake::query()->where('last_seen_at', '<', $cutoff)->get() as $row) {
            $package = (string) ($row->package ?? '');
            if ($package === '') {
                if ($row->last_seen_at !== null && Carbon::parse($row->last_seen_at)->lt($unverifiedCutoff)) {
                    $ids[] = $row->id;
                }
                continue;
            }

            $installed = $this->manifests->installedVersion($package);
            if ($installed === null || ($row->package_version !== null && $installed !== $row->package_version)) {
                $ids[] = $row->id;
            }
        }

        return empty($ids) ? 0 : PluginHandshake::query()->whereIn('id', $ids)->delete();
    }

    /**
     * Which kind of process this is. A queue worker is told apart by the
     * command it was started with, since it is a console process like any
     * other.
     */
    public static function currentContext(): string
    {
        try {
            $app = app();
            if (!$app->runningInConsole()) {
                return PluginHandshake::CONTEXT_WEB;
            }

            if (method_exists($app, 'runningConsoleCommand')
                && $app->runningConsoleCommand(['queue:work', 'queue:listen', 'horizon:work'])) {
                return PluginHandshake::CONTEXT_QUEUE;
            }
        } catch (\Throwable $e) {
            // Fall through: a process we can't place is reported as console.
        }

        return PluginHandshake::CONTEXT_CONSOLE;
    }

    /**
     * Write every pending announcement. Runs once every provider has booted,
     * so a plugin's capability list is complete whichever order the
     * providers ran in.
     */
    public function flushAnnouncements(): void
    {
        $pending = $this->pending;
        $this->pending = [];
        if (empty($pending)) {
            return;
        }

        $context = static::currentContext();
        $rows = [];
        foreach ($pending as $plugin => $details) {
            $rows[] = $this->describe($plugin, $details, $context, PluginHandshake::SOURCE_PLUGIN);
        }

        $this->write($rows, $context, PluginHandshake::SOURCE_PLUGIN);
    }

    /**
     * What a plugin looks like from this process. An announced version or
     * minimum beats what Composer and the manifest say.
     *
     * @return array{plugin_name: string, package: ?string, package_version: ?string, plugin_version: ?string, requires_core: ?string, capabilities: string[]}
     */
    protected function describe(string $plugin, array $details, string $context, string $source): array
    {
        $package = $this->packageFor($plugin);
        $installed = $package !== null ? $this->manifests->installedVersion($package) : null;

        $version = $details['version'] ?? $installed;
        $requires = $details['requires_core'] ?? ($package !== null ? $this->manifests->coreRequirement($package)['minimum'] : null);

        $capabilities = $this->bridge()->registeredCapabilityNames($plugin)[$plugin] ?? [];
        sort($capabilities);

        return [
            'plugin_name' => $plugin,
            'package' => $package,
            'package_version' => $installed,
            'plugin_version' => $version,
            'requires_core' => $requires,
            'capabilities' => array_values($capabilities),
        ];
    }

    /**
     * Upsert the rows that are due. The throttle state is one cache entry per
     * process kind and writer, so a page load costs one cache read when
     * nothing is due.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    protected function write(array $rows, string $context, string $source): void
    {
        if (empty($rows)) {
            return;
        }

        $stateKey = self::STATE_PREFIX . $source . ':' . $context;
        try {
            $state = Cache::get($stateKey);
        } catch (\Throwable $e) {
            $state = null;
        }
        $state = is_array($state) ? $state : [];

        $now = time();
        $due = [];
        foreach ($rows as $row) {
            $signature = md5(json_encode([
                $row['package'], $row['package_version'], $row['plugin_version'], $row['requires_core'], $row['capabilities'],
            ]));
            $last = $state[$row['plugin_name']] ?? null;
            if (is_array($last) && ($last['signature'] ?? null) === $signature
                && $now - (int) ($last['at'] ?? 0) < self::WRITE_INTERVAL_SECONDS) {
                continue;
            }

            $due[] = $row;
            // Recorded whether or not the write below succeeds, so a missing
            // table before the migration has run costs one attempt per
            // interval rather than one per page load.
            $state[$row['plugin_name']] = ['signature' => $signature, 'at' => $now];
        }

        if (empty($due)) {
            return;
        }

        try {
            $this->upsert($due, $context, $source, Carbon::now());
        } catch (\Throwable $e) {
            Log::debug('[Manager Core] Could not record plugin handshakes: ' . $e->getMessage());
        }

        try {
            Cache::put($stateKey, $state, self::WRITE_INTERVAL_SECONDS * 4);
        } catch (\Throwable $e) {
            // Without the cache the rows are simply written again next time.
        }
    }

    /** @param array<int, array<string, mixed>> $rows */
    protected function upsert(array $rows, string $context, string $source, Carbon $at): void
    {
        $values = array_map(fn (array $row) => [
            'plugin_name' => $row['plugin_name'],
            'context' => $context,
            'source' => $source,
            'package' => $row['package'],
            'package_version' => $row['package_version'],
            'plugin_version' => $row['plugin_version'],
            'requires_core' => $row['requires_core'],
            'capabilities' => json_encode($row['capabilities']),
            'first_seen_at' => $at,
            'last_seen_at' => $at,
        ], $rows);

        PluginHandshake::query()->upsert(
            $values,
            ['plugin_name', 'context', 'source'],
            ['package', 'package_version', 'plugin_version', 'requires_core', 'capabilities', 'last_seen_at']
        );
    }

    /**
     * Every plugin this process knows of: whatever registered a capability
     * here, every suite plugin whose class loads, and every installed package
     * whose manifest names its key, so a plugin the roster doesn't list is
     * still counted.
     *
     * @return string[]
     */
    protected function pluginsInThisProcess(): array
    {
        $plugins = array_keys($this->bridge()->registeredCapabilityNames());

        foreach (PluginBridge::suitePlugins() as $key => $entry) {
            if (!empty($entry['class']) && class_exists((string) $entry['class'])) {
                $plugins[] = (string) $key;
            }
        }

        $plugins = array_merge($plugins, array_keys(array_filter($this->packageMap())));

        $plugins = array_values(array_unique(array_filter(
            $plugins,
            fn ($key) => $key !== PluginBridge::SELF_KEY && preg_match(self::KEY_PATTERN, (string) $key)
        )));
        sort($plugins);

        return $plugins;
    }

    protected function packageFor(string $plugin): ?string
    {
        return $this->packageMap()[$plugin] ?? null;
    }

    /**
     * plugin key => Composer package, from the roster first and then from
     * each installed package's own manifest.
     *
     * @return array<string, ?string>
     */
    protected function packageMap(): array
    {
        if ($this->packages !== null) {
            return $this->packages;
        }

        $map = [];
        foreach ((array) config('manager-core.bridge.compatible_plugins', []) as $key => $entry) {
            $package = is_array($entry) ? ($entry['package'] ?? null) : null;
            if (is_string($package) && $package !== '' && $this->manifests->installedVersion($package) !== null) {
                $map[(string) $key] = $package;
            }
        }

        foreach (array_keys($this->manifests->installedPlugins()) as $package) {
            $key = $this->manifests->pluginKey($package);
            if ($key !== null && !isset($map[$key])) {
                $map[$key] = $package;
            }
        }

        return $this->packages = $map;
    }

    /**
     * @return array{version?: string, requires_core?: string}
     */
    protected function cleanDetails(array $details): array
    {
        $clean = [];
        foreach (['version' => 64, 'requires_core' => 32] as $field => $max) {
            $value = $details[$field] ?? null;
            if (is_string($value) && trim($value) !== '' && strlen(trim($value)) <= $max) {
                $clean[$field] = trim($value);
            }
        }

        return $clean;
    }

    protected function scheduleFlush(): void
    {
        if ($this->flushScheduled) {
            return;
        }

        $this->flushScheduled = true;
        $callback = function () {
            $this->flushScheduled = false;
            $this->flushAnnouncements();
        };

        $app = function_exists('app') ? app() : null;
        if ($app instanceof \Illuminate\Foundation\Application && !$app->isBooted()) {
            $app->booted($callback);

            return;
        }

        $callback();
    }

    protected function bridge(): PluginBridge
    {
        return app(PluginBridge::class);
    }
}
