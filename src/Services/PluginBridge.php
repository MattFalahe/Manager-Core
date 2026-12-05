<?php

namespace ManagerCore\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use ManagerCore\Exceptions\CapabilityCallException;
use ManagerCore\Exceptions\CapabilityNotFoundException;
use ManagerCore\Models\PluginRegistry;

/**
 * PluginBridge - Central hub for inter-plugin communication
 *
 * This service allows Manager Core and other plugins to:
 * - Discover and register compatible plugins
 * - Share services and capabilities
 * - Communicate via events and method calls
 *
 * Plugin statuses:
 * - active (green):   Installed AND actively sharing data with Manager Core
 * - installed (yellow): Installed but not using Manager Core services
 * - error (red):      Installed but communication error detected
 * - progress (orange): In development / not yet released
 * - inactive (gray):  Not installed
 */
class PluginBridge implements \ManagerCore\Contracts\PluginBridgeInterface
{
    /**
     * Registered plugins
     *
     * @var array
     */
    protected $plugins = [];

    /**
     * Plugins from outside the suite that announced themselves with
     * registerSelf(). Kept apart from $plugins so the ecosystem map, the
     * Plugin Registry table and getStatistics() still describe the suite.
     *
     * @var array
     */
    protected $externalPlugins = [];

    /**
     * Plugin capabilities registry
     *
     * @var array
     */
    protected $capabilities = [];

    /**
     * Capability names waiting to be stored on their plugin's registry row,
     * [pluginName => [capability1, capability2, ...]].
     *
     * Every plugin registers its capabilities while it boots, so in every
     * process: each page load, each scheduled command, each queue worker.
     * They are stored once the boot is over, in one query for all plugins,
     * rather than a lookup per capability. A plugin with no row yet keeps its
     * names here until discover() makes the row.
     *
     * @var array<string, array<string>>
     */
    protected $pendingCapabilities = [];

    /**
     * Whether storing the pending names is already waiting for the boot to end.
     *
     * @var bool
     */
    protected $flushScheduled = false;

    /**
     * Last error from a call() that returned null
     *
     * @var \Throwable|null
     */
    protected $lastError = null;

    /**
     * Cache key for plugin discovery
     */
    const CACHE_KEY = 'mc_plugin_bridge_registry';

    /**
     * The name Manager Core registers its own capabilities under. The
     * registry lists the plugins around Manager Core and has no row for it,
     * so these are never stored there: wherever Manager Core runs, they are
     * in memory.
     */
    const SELF_KEY = 'ManagerCore';

    /**
     * The Standalone explanation for a plugin listed before it connects:
     * the usual one sends the operator to a setting such a plugin lacks.
     */
    const COMING_SOON_REASON = 'Installed and part of the family, but this release of it doesn\'t connect to Manager Core yet, so there is nothing to switch on. A release that connects moves out of Standalone by itself.';

    /**
     * Discover and register all compatible plugins
     *
     * @param bool $forceRefresh Skip cache and re-scan
     * @return void
     */
    public function discover(bool $forceRefresh = false)
    {
        // H8: DB setting (Settings UI) overrides config. If the DB has the key,
        // its value is authoritative; otherwise fall back to config.
        try {
            $dbEnabled = \ManagerCore\Models\Setting::get('bridge.auto_discover', '__MC_NOT_SET__');
        } catch (\Throwable $e) {
            $dbEnabled = '__MC_NOT_SET__';
        }
        if ($dbEnabled !== '__MC_NOT_SET__') {
            $enabled = $dbEnabled === true || $dbEnabled === 1 || $dbEnabled === '1' || $dbEnabled === 'true';
            if (!$enabled) {
                return;
            }
        } elseif (!config('manager-core.bridge.auto_discover', true)) {
            return;
        }

        // Default 5 minutes — was 60. Plugin install/uninstall reflects within minutes.
        $cacheDuration = (int) config('manager-core.bridge.cache_duration', 5);

        if ($forceRefresh) {
            Cache::forget(self::CACHE_KEY);
        }

        // Detect class-list changes — auto-invalidate when the set of installed
        // plugin service-provider classes changes (composer install/remove)
        $compatiblePlugins = config('manager-core.bridge.compatible_plugins', []);
        $installedSet = [];
        foreach ($compatiblePlugins as $key => $cfg) {
            $cls = $cfg['class'] ?? null;
            if ($cls && class_exists($cls)) {
                $installedSet[] = $key;
            }
        }
        $signature = md5(implode(',', $installedSet));
        $cachedSignature = Cache::get(self::CACHE_KEY . ':signature');
        if ($cachedSignature !== null && $cachedSignature !== $signature) {
            Log::info('[Manager Core] Plugin set changed — invalidating Plugin Bridge cache');
            Cache::forget(self::CACHE_KEY);
        }
        Cache::put(self::CACHE_KEY . ':signature', $signature, ($cacheDuration * 60) * 24);

        $discovered = Cache::remember(self::CACHE_KEY, $cacheDuration * 60, function () {
            return $this->scanForPlugins();
        });

        // One scan covers both lists. Outside plugins carry 'external' => true.
        $this->plugins = [];
        $this->externalPlugins = [];
        foreach ($discovered as $pluginKey => $plugin) {
            if (!empty($plugin['external'])) {
                $this->externalPlugins[$pluginKey] = $plugin;
            } else {
                $this->plugins[$pluginKey] = $plugin;
            }
        }

        // Store the names of any plugin whose row the scan just made. While
        // the app is booting this waits for the boot to end, with the rest.
        if (!empty($this->pendingCapabilities)) {
            $this->scheduleCapabilityFlush();
        }

        \ManagerCore\Helpers\LogWhenChanged::write('debug', 'bridge_discovered', [array_keys($this->plugins), array_keys($this->externalPlugins)],
            '[Manager Core] Plugin Bridge discovered ' . count($this->plugins) . ' plugins and '
            . count($this->externalPlugins) . ' from outside the suite');
    }

    /**
     * Scan for compatible plugins and determine their connection status
     *
     * @return array
     */
    protected function scanForPlugins()
    {
        $discoveredPlugins = [];
        $compatiblePlugins = static::suitePlugins();

        // Plugins from outside the suite, from the rows registerSelf() wrote.
        // They go through the same signals and states as the suite. A suite
        // plugin left out of the list above is still never one of them.
        $externalPlugins = $this->getSelfRegisteredPlugins(config('manager-core.bridge.compatible_plugins', []));

        // Pricing-type subscriptions
        $activeSubscriptions = $this->getActivePricingSubscriptionCounts();

        // M8: also count EventBus subscriptions, ESI handler registrations, and capabilities
        $activeEventSubs = $this->getActiveEventSubscriptions();
        $activeEsiHandlers = $this->getActiveEsiHandlers();
        $recentEventPublishers = $this->getRecentEventPublishers();

        // Outbound-publish channels: for each plugin that PUBLISHES events,
        // how many OTHER plugins subscribe to what it publishes. Captures the
        // wiring of publishers whose events are rare (e.g. Corp Wallet Manager
        // publishes member.* milestones that HR subscribes to — a real, wired
        // contract — but those events only fire when a member crosses a
        // threshold, so the 24h live-traffic signal stays zero and the plugin
        // looked merely "discovered" despite being plumbed into the ecosystem).
        $outboundChannels = $this->getOutboundPublishChannels();

        // 2026-05-12 diagnostic-surface improvements: per-plugin "last event
        // activity" timestamps. These let operators tell a healthy plugin
        // ("active 30s ago") apart from a stale one ("idle 6h+") without
        // having to dig into manager_core_event_log directly.
        $lastPublishedAt = $this->getLastEventPublishedPerPlugin();
        $lastReceivedAt  = $this->getLastEventReceivedPerPlugin();

        // 6-state model: error signals. A plugin is "Error" when an event
        // dispatch to it is actively failing — an open circuit breaker, or
        // repeated failed dispatches in the last hour.
        $errorCounts  = $this->getSubscriberErrorCounts(60);
        $openCircuits = $this->getOpenCircuitCounts();

        foreach ($compatiblePlugins + $externalPlugins as $pluginKey => $pluginConfig) {
            $external = isset($externalPlugins[$pluginKey]);
            $providerClass = $pluginConfig['class'] ?? null;
            $subscriptionName = $pluginConfig['subscription_name'] ?? null;

            if (!$providerClass) {
                continue;
            }

            $installed = class_exists($providerClass);

            // Multiple integration signals
            $pricingSubCount = $subscriptionName && isset($activeSubscriptions[$subscriptionName])
                ? $activeSubscriptions[$subscriptionName]
                : 0;
            $eventSubCount = $activeEventSubs[$pluginKey] ?? 0;
            $esiHandlerCount = $activeEsiHandlers[$pluginKey] ?? 0;
            $publishedRecently = $recentEventPublishers[$pluginKey] ?? 0;
            $capabilityCount = isset($this->capabilities[$pluginKey]) ? count($this->capabilities[$pluginKey]) : 0;

            $integrationCount = $pricingSubCount + $eventSubCount + $esiHandlerCount + $publishedRecently;
            $errorCount       = $errorCounts[$pluginKey] ?? 0;
            $openCircuitCount = $openCircuits[$pluginKey] ?? 0;

            // 6-state model. "Channels" = distinct integration channels the
            // plugin has wired or used: pricing, event subscriptions, ESI
            // handlers, event publishing. "Live traffic" = a real event
            // actually flowed (published or received) within the last 24h.
            // Distinct OTHER plugins that subscribe to events this plugin
            // publishes. >0 means a real outbound integration contract exists
            // even if no event has fired in the 24h live-traffic window.
            $outboundConsumerCount = $outboundChannels[$pluginKey] ?? 0;

            $channels = 0;
            if ($pricingSubCount > 0)        { $channels++; }
            if ($eventSubCount > 0)          { $channels++; }
            if ($esiHandlerCount > 0)        { $channels++; }
            if ($publishedRecently > 0)      { $channels++; }
            if ($outboundConsumerCount > 0)  { $channels++; }

            $receivedRecently = isset($lastReceivedAt[$pluginKey])
                && $this->isWithinDay($lastReceivedAt[$pluginKey]);
            $liveTraffic = $publishedRecently > 0 || $receivedRecently;

            // Error means "broken right now": an open circuit breaker, or
            // 3+ failed dispatches in the last hour. Transient blips don't count.
            $hasError = $openCircuitCount > 0 || $errorCount >= 3;

            $state  = $this->determinePluginState($installed, $hasError, $channels, $liveTraffic, $capabilityCount);
            $status = $this->legacyStatusFor($state);   // back-compat alias

            $discoveredPlugins[$pluginKey] = [
                'name' => $pluginConfig['name'],
                'class' => $providerClass,
                'package' => $pluginConfig['package'],
                'icon' => $pluginConfig['icon'] ?? 'fa-puzzle-piece',
                'installed' => $installed,
                'state' => $state,
                'state_reason' => $state === 'standalone' && !empty($pluginConfig['coming_soon'])
                    ? self::COMING_SOON_REASON
                    : $this->describePluginState(
                        $state, $pricingSubCount, $eventSubCount, $esiHandlerCount,
                        $publishedRecently, $capabilityCount, $liveTraffic,
                        $errorCount, $openCircuitCount, $outboundConsumerCount
                    ),
                'status' => $status,   // legacy 3+1 value — DiagnosticController + getStatistics still read this
                'subscription_count' => $pricingSubCount,                  // legacy field name kept for back-compat
                'integration' => [
                    'pricing_subscriptions' => $pricingSubCount,
                    'event_subscriptions' => $eventSubCount,
                    'esi_handlers' => $esiHandlerCount,
                    'events_published_24h' => $publishedRecently,
                    'consumed_by_plugins' => $outboundConsumerCount,
                    'capabilities' => $capabilityCount,
                    'channels' => $channels,
                    'live_traffic' => $liveTraffic,
                    'error_count' => $errorCount,
                    'open_circuits' => $openCircuitCount,
                ],
                // 2026-05-12: timestamps for the bridge dashboard's
                // "Last Activity" column. Either or both may be null
                // if the plugin has never published or received an event.
                'last_published_at' => $lastPublishedAt[$pluginKey] ?? null,
                'last_received_at'  => $lastReceivedAt[$pluginKey] ?? null,
                'subscription_name' => $subscriptionName,
                'external' => $external,
            ];

            // Update database registry
            if ($installed) {
                // An outside plugin's row holds the name, package and icon it
                // registered with, which updateRegistry() would overwrite.
                if (!$external) {
                    $this->updateRegistry($pluginKey, $providerClass, $status, $integrationCount, $state);
                }

                // Now that the registry row exists, flush any buffered capabilities
                $this->flushPendingCapabilities($pluginKey);

                // L6: prune capabilities that the plugin no longer registers
                $this->pruneStaleCapabilities($pluginKey);

                Log::debug("[Manager Core] Discovered plugin: {$pluginConfig['name']} (status: {$status}, integration: {$integrationCount})");
            }
        }

        return $discoveredPlugins;
    }

    /**
     * The suite's plugins as this install lists them: every one in
     * compatible_plugins, less those marked only_when_installed whose class
     * doesn't load. Every other plugin shows as Offline where it isn't
     * installed.
     *
     * @return array [plugin_key => compatible_plugins entry]
     */
    public static function suitePlugins(): array
    {
        $plugins = (array) config('manager-core.bridge.compatible_plugins', []);

        return array_filter($plugins, fn ($plugin) => empty($plugin['only_when_installed'])
            || (!empty($plugin['class']) && static::classLoads((string) $plugin['class'])));
    }

    protected static function classLoads(string $class): bool
    {
        return class_exists($class);
    }

    /**
     * Registry rows that registerSelf() wrote for plugins outside the suite,
     * shaped like compatible_plugins entries so scanForPlugins() can treat
     * both the same way.
     *
     * A row is left out when the plugin is part of the suite, when its class
     * no longer loads (the plugin was removed), when the cleanup command has
     * deactivated it, or when its key isn't a plain slug. The key ends up in
     * URLs and element ids.
     *
     * @param array $compatiblePlugins
     * @return array [plugin_key => ['name', 'class', 'package', 'icon', 'subscription_name']]
     */
    protected function getSelfRegisteredPlugins(array $compatiblePlugins): array
    {
        try {
            $rows = PluginRegistry::where('is_active', true)->orderBy('plugin_name')->get();
        } catch (\Throwable $e) {
            return [];
        }

        $plugins = [];
        foreach ($rows as $row) {
            $key = (string) $row->plugin_name;
            $meta = is_array($row->metadata) ? $row->metadata : [];

            if (empty($meta['self_registered'])
                || isset($compatiblePlugins[$key])
                || $key === 'manager-core'
                || !preg_match('/^[a-z0-9][a-z0-9_.-]*$/', $key)
                || !$row->plugin_class
                || !class_exists($row->plugin_class)) {
                continue;
            }

            $plugins[$key] = [
                'name' => (string) ($meta['name'] ?? $key),
                'class' => $row->plugin_class,
                'package' => (string) ($meta['package'] ?? $key),
                'icon' => (string) ($meta['icon'] ?? 'fa-puzzle-piece'),
                'subscription_name' => $meta['subscription_name'] ?? null,
            ];
        }

        return $plugins;
    }

    /**
     * L6: Reconcile PluginRegistry.capabilities against the in-memory map.
     *
     * If a plugin used to register 'foo.bar' but no longer does, the DB row
     * still lists it. This compares the persisted list against the live
     * $this->capabilities[$pluginName] map and trims anything that's no
     * longer present. Only run after the plugin has had a chance to call
     * registerCapability() during boot.
     */
    protected function pruneStaleCapabilities(string $pluginName): void
    {
        try {
            $plugin = PluginRegistry::where('plugin_name', $pluginName)->first();
            if (!$plugin) {
                return;
            }

            $persisted = $plugin->capabilities ?? [];
            $live = isset($this->capabilities[$pluginName]) ? array_keys($this->capabilities[$pluginName]) : [];

            // Only prune when we know the plugin booted in this process — i.e.
            // we have at least one live capability registered. If $live is empty
            // it means the plugin's service provider hasn't run in this request
            // (e.g. an artisan command), and we'd incorrectly drop everything.
            if (empty($live)) {
                return;
            }

            $stale = array_values(array_diff($persisted, $live));
            if (empty($stale)) {
                return;
            }

            $cleaned = array_values(array_intersect($persisted, $live));
            $plugin->update(['capabilities' => $cleaned]);

            Log::info("[Manager Core] Pruned stale capabilities from {$pluginName}", ['pruned' => $stale]);
        } catch (\Throwable $e) {
            // Non-fatal — capabilities map will self-heal on next boot
            Log::warning("[Manager Core] Could not prune stale capabilities for {$pluginName}: " . $e->getMessage());
        }
    }

    /**
     * M8: count EventBus subscriptions per plugin.
     *
     * @return array [plugin_name => count]
     */
    protected function getActiveEventSubscriptions(): array
    {
        try {
            return DB::table('manager_core_event_subscriptions')
                ->where('is_active', true)
                ->select('subscriber_plugin', DB::raw('COUNT(*) as count'))
                ->groupBy('subscriber_plugin')
                ->pluck('count', 'subscriber_plugin')
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * M8: count ESI notification handlers per plugin (from in-memory registry).
     *
     * @return array [plugin_name => count]
     */
    protected function getActiveEsiHandlers(): array
    {
        try {
            $registry = app(\ManagerCore\Services\ESI\EsiNotificationRegistry::class);
            $byPlugin = $registry->getRegistrationsByPlugin();
            $counts = [];
            foreach ($byPlugin as $plugin => $data) {
                $counts[$plugin] = count($data['handlers'] ?? []);
            }
            return $counts;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * M8: count publishers that published an event in the last 24h.
     *
     * @return array [plugin_name => count_of_distinct_event_names]
     */
    protected function getRecentEventPublishers(): array
    {
        try {
            return DB::table('manager_core_event_log')
                ->where('created_at', '>=', now()->subDay())
                ->select('publisher_plugin', DB::raw('COUNT(DISTINCT event_name) as count'))
                ->groupBy('publisher_plugin')
                ->pluck('count', 'publisher_plugin')
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * For each registered publisher plugin, count how many DISTINCT OTHER
     * plugins have an active event subscription matching one of its
     * publisher prefixes.
     *
     * This is the OUTBOUND-publish channel signal — "does anyone subscribe
     * to what I publish?". It captures a real, wired integration contract
     * that the inbound-only signals (do I subscribe / have pricing / ESI /
     * publish-in-24h) miss for publishers whose events are RARE.
     *
     * Worked example: Corp Wallet Manager owns the wallet.* + member.*
     * prefixes and publishes member.contribution.* / member.tax.* /
     * wallet.unusual_recipient_detected. HR Manager subscribes to all of
     * them. That's a genuine wiring — but those events only fire when a
     * member crosses a contribution threshold (rare), so the 24h
     * live-traffic signal stays at zero and CWM looked like a bare
     * "discovered" plugin despite being plumbed straight into HR. Counting
     * the subscription relationship promotes it to "partial" where it
     * belongs. Blueprint Manager (blueprint.* consumed by HR) is the same
     * shape.
     *
     * Self-subscriptions don't count (a plugin subscribing to its own
     * events isn't an integration channel). Matching is prefix-based:
     * a subscription pattern like `member.contribution.stalled` or
     * `member.*` both match the publisher prefix `member.`.
     *
     * @return array [publisher_plugin => distinct_consumer_plugin_count]
     */
    protected function getOutboundPublishChannels(): array
    {
        $result = [];
        try {
            $prefixMap = config('manager-core.events.publisher_prefixes', []);
            if (empty($prefixMap)) {
                return [];
            }

            // All active subscriptions with their patterns (not just counts —
            // we need the pattern string to prefix-match against publishers).
            $subs = DB::table('manager_core_event_subscriptions')
                ->where('is_active', true)
                ->get(['subscriber_plugin', 'event_pattern']);

            foreach ($prefixMap as $publisherPlugin => $prefixes) {
                $consumers = [];
                foreach ($subs as $sub) {
                    // A plugin subscribing to its own published events isn't
                    // an outbound integration channel.
                    if ($sub->subscriber_plugin === $publisherPlugin) {
                        continue;
                    }
                    foreach ((array) $prefixes as $prefix) {
                        if (str_starts_with((string) $sub->event_pattern, (string) $prefix)) {
                            $consumers[$sub->subscriber_plugin] = true;
                            break; // one prefix match is enough for this subscription
                        }
                    }
                }
                if (!empty($consumers)) {
                    $result[$publisherPlugin] = count($consumers);
                }
            }
        } catch (\Throwable $e) {
            // event_subscriptions table missing / early boot — no plugin
            // gets the outbound bonus channel. Non-fatal.
        }
        return $result;
    }

    /**
     * 2026-05-12: per-plugin timestamp of the most recent event publish
     * (from manager_core_event_log).
     *
     * Used by the bridge dashboard "Last Activity" column. A plugin that
     * publishes frequently shows "30s ago"; one that hasn't published in
     * hours shows the staleness so operators notice quickly.
     *
     * Returns a map keyed by publisher_plugin → Carbon-parseable string
     * (or null/missing if the plugin has never published).
     *
     * @return array<string, string>
     */
    protected function getLastEventPublishedPerPlugin(): array
    {
        try {
            return DB::table('manager_core_event_log')
                ->select('publisher_plugin', DB::raw('MAX(created_at) as last_at'))
                ->groupBy('publisher_plugin')
                ->pluck('last_at', 'publisher_plugin')
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * 2026-05-12: per-plugin timestamp of the most recent event RECEPTION.
     *
     * Best-effort approximation since the event_log table records publishes,
     * not receptions, directly. We approximate "received recently" by
     * looking at event_log rows where this plugin's subscriber_plugin
     * pattern matched (subscriber_count >= 1) and the event_name fits one
     * of their subscription patterns. For a clean view, this uses the most
     * recent published event whose pattern matches any of the plugin's
     * active subscriptions.
     *
     * @return array<string, string>
     */
    protected function getLastEventReceivedPerPlugin(): array
    {
        try {
            // Get each plugin's active event_pattern subscriptions
            $subs = DB::table('manager_core_event_subscriptions')
                ->where('is_active', true)
                ->select('subscriber_plugin', 'event_pattern')
                ->get()
                ->groupBy('subscriber_plugin');

            $result = [];

            foreach ($subs as $pluginKey => $rows) {
                // Translate fnmatch patterns to SQL LIKE. fnmatch('structure.alert.*', X)
                // is equivalent to LIKE 'structure.alert.%'. Replace '*' with '%' and
                // '?' with '_'. (Subscription patterns rarely use '?', but we cover it
                // for completeness.)
                $likePatterns = $rows->pluck('event_pattern')
                    ->map(fn($p) => str_replace(['*', '?'], ['%', '_'], $p))
                    ->all();

                if (empty($likePatterns)) {
                    continue;
                }

                $query = DB::table('manager_core_event_log')
                    ->where('subscriber_count', '>=', 1);

                // OR-chain the LIKE conditions for this plugin's patterns
                $query->where(function ($q) use ($likePatterns) {
                    foreach ($likePatterns as $pattern) {
                        $q->orWhere('event_name', 'LIKE', $pattern);
                    }
                });

                $maxAt = $query->max('created_at');
                if ($maxAt) {
                    $result[$pluginKey] = $maxAt;
                }
            }

            return $result;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Get pricing-type subscription counts grouped by plugin name.
     *
     * L5 — renamed from `getActiveSubscriptions` for clarity. The previous name
     * was misleading because it counted only `manager_core_type_subscriptions`
     * (pricing) rows, not event_subscriptions or any other "active" signal.
     *
     * @return array [plugin_name => count]
     */
    protected function getActivePricingSubscriptionCounts(): array
    {
        try {
            return DB::table('manager_core_type_subscriptions')
                ->select('plugin_name', DB::raw('COUNT(*) as count'))
                ->groupBy('plugin_name')
                ->pluck('count', 'plugin_name')
                ->toArray();
        } catch (\Exception $e) {
            Log::warning('[Manager Core] Could not query subscriptions: ' . $e->getMessage());
            return [];
        }
    }

    // A10: removed deprecated `getActiveSubscriptions()` alias (was protected,
    // never called externally, last surviving caller updated to use
    // getActivePricingSubscriptionCounts() in scanForPlugins). If a downstream
    // plugin extended PluginBridge and overrode the protected method, they'll
    // need to rename — but that's an unsupported extension pattern.

    // ---------------------------------------------------------------------
    // 6-state plugin model (offline / standalone / discovered / partial /
    // full / error). Replaces the old binary active-vs-installed split.
    // ---------------------------------------------------------------------

    /**
     * Per-plugin count of failed event dispatches in a recent window.
     *
     * Scans manager_core_event_log rows whose status is failed/partial_failure
     * and tallies the per-error `subscriber` field. Used to flag the Error
     * state — a plugin whose handler is actively rejecting events.
     *
     * @param int $windowMinutes lookback window
     * @return array [plugin_name => failed_dispatch_count]
     */
    protected function getSubscriberErrorCounts(int $windowMinutes = 60): array
    {
        try {
            $rows = DB::table('manager_core_event_log')
                ->where('created_at', '>=', now()->subMinutes($windowMinutes))
                ->whereIn('status', ['failed', 'partial_failure'])
                ->whereNotNull('errors')
                ->pluck('errors');

            $counts = [];
            foreach ($rows as $errorsJson) {
                $errs = is_string($errorsJson) ? json_decode($errorsJson, true) : $errorsJson;
                if (!is_array($errs)) {
                    continue;
                }
                foreach ($errs as $err) {
                    $subscriber = is_array($err) ? ($err['subscriber'] ?? null) : null;
                    if ($subscriber) {
                        $counts[$subscriber] = ($counts[$subscriber] ?? 0) + 1;
                    }
                }
            }
            return $counts;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Per-plugin count of EventBus circuit breakers currently open.
     *
     * The EventBus opens a circuit (cache key `mc_cb_<hash>_open`) after a
     * subscriber's handler fails repeatedly. Mirrors EventBus::circuitBreakerKey()
     * so the key derivation stays consistent.
     *
     * @return array [plugin_name => open_circuit_count]
     */
    protected function getOpenCircuitCounts(): array
    {
        try {
            $subs = DB::table('manager_core_event_subscriptions')
                ->where('is_active', true)
                ->select('subscriber_plugin', 'handler_capability')
                ->get();

            $counts = [];
            foreach ($subs as $sub) {
                $cbKey = 'mc_cb_' . md5($sub->subscriber_plugin . '|' . $sub->handler_capability);
                if (Cache::get($cbKey . '_open')) {
                    $counts[$sub->subscriber_plugin] = ($counts[$sub->subscriber_plugin] ?? 0) + 1;
                }
            }
            return $counts;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Is a timestamp string within the last 24 hours?
     */
    protected function isWithinDay($dateString): bool
    {
        if (!$dateString) {
            return false;
        }
        try {
            return \Carbon\Carbon::parse($dateString)->gt(now()->subDay());
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Resolve a plugin's 6-state value from its integration signals.
     *
     * - offline    : service-provider class not loadable
     * - error      : an event dispatch is actively failing
     * - full       : 2+ integration channels wired AND live traffic in 24h
     * - partial    : at least one channel wired (but not "full")
     * - discovered : registered bridge capabilities, but no wiring / no traffic
     * - standalone : installed, zero Manager Core integration (opted out)
     */
    protected function determinePluginState(bool $installed, bool $hasError, int $channels, bool $liveTraffic, int $capabilityCount): string
    {
        if (!$installed) {
            return 'offline';
        }
        if ($hasError) {
            return 'error';
        }
        if ($channels >= 2 && $liveTraffic) {
            return 'full';
        }
        if ($channels >= 1) {
            return 'partial';
        }
        if ($capabilityCount > 0) {
            return 'discovered';
        }
        return 'standalone';
    }

    /**
     * Map a 6-state value back to the legacy 3+1 status string so existing
     * consumers (DiagnosticController, getStatistics) keep working unchanged.
     */
    protected function legacyStatusFor(string $state): string
    {
        switch ($state) {
            case 'full':
            case 'partial':
                return 'active';
            case 'error':
                return 'error';
            case 'offline':
                return 'inactive';
            case 'discovered':
            case 'standalone':
            default:
                return 'installed';
        }
    }

    /**
     * Build a plain-English explanation of why a plugin is in its state.
     * Shown on the bridge dashboard so operators understand the colour.
     */
    protected function describePluginState(
        string $state,
        int $pricing,
        int $eventSubs,
        int $esi,
        int $published,
        int $caps,
        bool $liveTraffic,
        int $errorCount,
        int $openCircuits,
        int $outboundConsumers = 0
    ): string {
        switch ($state) {
            case 'offline':
                return 'Service provider class not loadable — the plugin is not installed via composer.';

            case 'standalone':
                return 'Installed and integration-capable, but not currently wired to Manager Core (no capabilities, subscriptions, or events). This is normal when the plugin is configured to run independently — e.g. set to use its own price provider instead of Manager Core. Enable the relevant integration in the plugin\'s own settings (for example, select Manager Core as its price provider) and it will move to Partial automatically.';

            case 'discovered':
                return $caps . ' ' . ($caps === 1 ? 'capability' : 'capabilities')
                    . ' registered with the bridge, but no pricing / event / ESI wiring and no event traffic.';

            case 'error':
                $bits = [];
                if ($openCircuits > 0) {
                    $bits[] = $openCircuits . ' subscription circuit breaker' . ($openCircuits === 1 ? '' : 's') . ' open';
                }
                if ($errorCount > 0) {
                    $bits[] = $errorCount . ' failed dispatch' . ($errorCount === 1 ? '' : 'es') . ' in the last hour';
                }
                return 'Communication failure: ' . implode('; ', $bits) . '.';

            case 'partial':
            case 'full':
                $wired = [];
                if ($pricing > 0) {
                    $wired[] = $pricing . ' pricing ' . ($pricing === 1 ? 'subscription' : 'subscriptions');
                }
                if ($eventSubs > 0) {
                    $wired[] = $eventSubs . ' event ' . ($eventSubs === 1 ? 'subscription' : 'subscriptions');
                }
                if ($esi > 0) {
                    $wired[] = $esi . ' ESI ' . ($esi === 1 ? 'handler' : 'handlers');
                }
                if ($published > 0) {
                    $wired[] = $published . ' event ' . ($published === 1 ? 'type' : 'types') . ' published in 24h';
                }
                if ($outboundConsumers > 0) {
                    $wired[] = 'publishes events consumed by ' . $outboundConsumers . ' ' . ($outboundConsumers === 1 ? 'plugin' : 'plugins');
                }
                $label = $state === 'full' ? 'Full data exchange' : 'Partial data exchange';
                $desc = $label . ': ' . (empty($wired) ? 'integrating' : implode(', ', $wired)) . '.';
                if ($state === 'partial' && !$liveTraffic) {
                    $desc .= ' Wired, but no event traffic in the last 24h.';
                }
                return $desc;
        }

        return '';
    }

    /**
     * M10: Self-register a plugin with the bridge at runtime.
     *
     * Plugins NOT listed in the hardcoded compatible_plugins config can call
     * this from their service-provider boot() to appear in the bridge UI,
     * under Compatible Plugins on the Plugin Bridge page and in Diagnostics.
     * The plugin's package, name, icon, and provider class are persisted to
     * PluginRegistry so the discover() pass picks them up on the next scan.
     *
     * Example (from any plugin's boot()):
     *
     *   if (class_exists(\ManagerCore\Services\PluginBridge::class)) {
     *       app(\ManagerCore\Services\PluginBridge::class)->registerSelf('my-plugin', [
     *           'name' => 'My Plugin',
     *           'class' => \MyPlugin\MyPluginServiceProvider::class,
     *           'package' => 'vendor/my-plugin',
     *           'icon' => 'fa-cog',
     *           'subscription_name' => null,
     *       ]);
     *   }
     *
     * Idempotent — repeated calls don't create duplicate rows.
     *
     * @param string $pluginKey URL-safe plugin slug (e.g. 'my-plugin')
     * @param array $info ['name'=>str, 'class'=>FQN, 'package'=>str, 'icon'=>str, 'subscription_name'=>?str]
     * @return void
     */
    public function registerSelf(string $pluginKey, array $info): void
    {
        $providerClass = $info['class'] ?? null;
        if (!$providerClass || !class_exists($providerClass)) {
            return;
        }

        // Don't downgrade a plugin that discover() already resolved with the
        // full 6-state model. registerSelf() exists for plugins NOT in the
        // hardcoded compatible_plugins list. When a plugin is BOTH in that
        // list AND calls registerSelf defensively (SeAT Broadcast does this,
        // see DiscordPingsServiceProvider — it covers older MC builds that
        // didn't ship the hardcoded entry), the rich discovered entry must
        // win. It carries 'state', 'state_reason' and 'integration'; this
        // minimal stub carries none of those and hardcodes status='installed'.
        // Overwriting the discovered entry made SeAT Broadcast show as a bare
        // "installed" on the Plugin Connections tab + a stateless node on the
        // ecosystem map, despite being fully wired (2 event subs + outbound
        // publishing + live traffic = Full exchange). The map-replacement in
        // discover() handles the reverse boot order (stub created first, then
        // discover() rebuilds the whole map richly), so guarding here covers
        // both orderings.
        $existing = $this->plugins[$pluginKey] ?? null;
        $alreadyDiscovered = is_array($existing) && array_key_exists('state', $existing);

        if (!$alreadyDiscovered) {
            // Update in-memory plugins map for this request lifecycle
            $this->plugins[$pluginKey] = [
                'name' => $info['name'] ?? $pluginKey,
                'class' => $providerClass,
                'package' => $info['package'] ?? $pluginKey,
                'icon' => $info['icon'] ?? 'fa-puzzle-piece',
                'installed' => true,
                'status' => 'installed',
                'subscription_count' => 0,
                'self_registered' => true,
            ];
        }

        $values = [
            'plugin_class' => $providerClass,
            'is_active' => true,
            'metadata' => [
                'self_registered' => true,
                'name' => $info['name'] ?? $pluginKey,
                'package' => $info['package'] ?? null,
                'icon' => $info['icon'] ?? null,
                'subscription_name' => $info['subscription_name'] ?? null,
            ],
        ];

        // A plugin calls this as it boots, so in every process. Its row is
        // written at most once a minute, like touchActivity(), unless what it
        // registers has changed.
        $cacheKey = 'mc_bridge_self_' . $pluginKey;
        $signature = md5(serialize($values));
        try {
            $written = Cache::get($cacheKey);
        } catch (\Throwable $e) {
            $written = null;
        }
        if (is_array($written) && ($written['signature'] ?? null) === $signature
            && time() - (int) ($written['at'] ?? 0) < 60) {
            return;
        }

        // Persist to registry so it survives until the next discover() pass
        try {
            $this->saveSelfRegistration($pluginKey, $values + ['last_seen_at' => now()]);

            // Flush any pending capabilities for this plugin
            $this->flushPendingCapabilities($pluginKey);

            Log::debug("[Manager Core] Plugin '{$pluginKey}' self-registered with the Plugin Bridge");
        } catch (\Throwable $e) {
            Log::warning("[Manager Core] Could not persist self-registration for {$pluginKey}: " . $e->getMessage());

            return;
        }

        try {
            Cache::put($cacheKey, ['signature' => $signature, 'at' => time()], 120);
        } catch (\Throwable $e) {
            // Without the cache the row is simply written again next time.
        }
    }

    /**
     * Write the registry row of a plugin that registered itself.
     *
     * @param string $pluginKey
     * @param array $values
     * @return void
     */
    protected function saveSelfRegistration(string $pluginKey, array $values): void
    {
        PluginRegistry::updateOrCreate(['plugin_name' => $pluginKey], $values);
    }

    /**
     * Update plugin registry in database
     *
     * @param string $pluginName
     * @param string $providerClass
     * @param string $status        Legacy 3+1 status (active/installed/inactive/error)
     * @param int $subscriptionCount
     * @param string|null $state     6-state granular value (full/partial/discovered/standalone/offline/error)
     * @return void
     */
    protected function updateRegistry($pluginName, $providerClass, $status = 'installed', $subscriptionCount = 0, $state = null)
    {
        try {
            PluginRegistry::updateOrCreate(
                ['plugin_name' => $pluginName],
                [
                    'plugin_class' => $providerClass,
                    'is_active' => $status === 'active',
                    'metadata' => [
                        'status' => $status,
                        'state' => $state,
                        'subscription_count' => $subscriptionCount,
                    ],
                    'last_seen_at' => now(),
                ]
            );
        } catch (\Exception $e) {
            // Gracefully handle missing tables during installation/migration
            Log::warning("[Manager Core] Could not update plugin registry for {$pluginName}: " . $e->getMessage());
        }
    }

    /**
     * Check if a plugin is available
     *
     * @param string $pluginName
     * @return bool
     */
    public function hasPlugin($pluginName)
    {
        return isset($this->plugins[$pluginName]) && ($this->plugins[$pluginName]['installed'] ?? false);
    }

    /**
     * Get plugin information
     *
     * @param string $pluginName
     * @return array|null
     */
    public function getPlugin($pluginName)
    {
        return $this->plugins[$pluginName] ?? null;
    }

    /**
     * Get all registered plugins
     *
     * @return array
     */
    public function getPlugins()
    {
        return $this->plugins;
    }

    /**
     * Plugins from outside the suite that registered themselves, with the
     * same fields as getPlugins() plus 'external' => true. Filled by
     * discover(); the Plugin Bridge page lists them under Compatible Plugins.
     *
     * @return array
     */
    public function getExternalPlugins()
    {
        return $this->externalPlugins;
    }

    /**
     * Register a capability that this or another plugin provides
     *
     * The handler can be called at once. Its name is stored on the plugin's
     * registry row once the boot is over (see $pendingCapabilities), for
     * bridge.discoverCapabilities and the Plugin Bridge page. Manager Core's
     * own are never stored there (see SELF_KEY).
     *
     * @param string $pluginName
     * @param string $capability
     * @param callable $handler
     * @return void
     */
    public function registerCapability($pluginName, $capability, callable $handler)
    {
        if (!isset($this->capabilities[$pluginName])) {
            $this->capabilities[$pluginName] = [];
        }

        $this->capabilities[$pluginName][$capability] = $handler;

        if ($pluginName === self::SELF_KEY) {
            return;
        }

        if (!in_array($capability, $this->pendingCapabilities[$pluginName] ?? [], true)) {
            $this->pendingCapabilities[$pluginName][] = $capability;
        }

        $this->scheduleCapabilityFlush();
    }

    /**
     * Store every pending name once the boot is over, or now if it is.
     *
     * @return void
     */
    protected function scheduleCapabilityFlush(): void
    {
        if ($this->flushScheduled) {
            return;
        }

        $this->flushScheduled = true;
        $this->whenBooted(function () {
            $this->flushScheduled = false;
            $this->flushAllPendingCapabilities();
        });
    }

    /**
     * Run $callback once every service provider has booted, or now when that
     * has already happened or there is no Laravel application around it.
     *
     * @param callable $callback
     * @return void
     */
    protected function whenBooted(callable $callback): void
    {
        $app = function_exists('app') ? app() : null;
        if ($app instanceof \Illuminate\Foundation\Application && !$app->isBooted()) {
            $app->booted($callback);

            return;
        }

        $callback();
    }

    /**
     * Store the pending names of every plugin that has a registry row, with
     * one query for all the rows.
     *
     * @return void
     */
    protected function flushAllPendingCapabilities(): void
    {
        if (empty($this->pendingCapabilities)) {
            return;
        }

        try {
            foreach ($this->registryRows(array_keys($this->pendingCapabilities)) as $pluginName => $row) {
                $this->storePendingCapabilities((string) $pluginName, $row);
            }
        } catch (\Exception $e) {
            // Table may not exist during install/migration: keep buffered
            Log::warning('[Manager Core] Could not store plugin capabilities: ' . $e->getMessage());
        }
    }

    /**
     * Flush buffered capabilities to PluginRegistry for a given plugin
     *
     * Called from discover() right after it makes or updates the plugin's
     * row, and from registerSelf().
     *
     * @param string $pluginName
     * @return bool true if capabilities were persisted to the DB, false if still buffered
     */
    protected function flushPendingCapabilities($pluginName): bool
    {
        if (empty($this->pendingCapabilities[$pluginName])) {
            return true; // nothing to flush — treat as "persisted"
        }

        try {
            $plugin = $this->registryRows([$pluginName])[$pluginName] ?? null;
            if (!$plugin) {
                // Registry row doesn't exist yet — keep buffered for next attempt
                return false;
            }

            $this->storePendingCapabilities($pluginName, $plugin);

            return true;
        } catch (\Exception $e) {
            // Table may not exist during install/migration — keep buffered
            Log::warning("[Manager Core] Could not flush capabilities for {$pluginName}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Add a plugin's pending names to its row. A name the plugin no longer
     * registers comes off in pruneStaleCapabilities(), not here.
     *
     * @param string $pluginName
     * @param PluginRegistry $row
     * @return void
     */
    protected function storePendingCapabilities(string $pluginName, $row): void
    {
        $existing = $row->capabilities ?? [];
        $merged = array_values(array_unique(array_merge($existing, $this->pendingCapabilities[$pluginName] ?? [])));

        if ($merged !== $existing) {
            $this->saveCapabilities($row, $merged);
            Log::info("[Manager Core] Stored capabilities for {$pluginName}", ['added' => array_values(array_diff($merged, $existing))]);
        }

        unset($this->pendingCapabilities[$pluginName]);
    }

    /**
     * Registry rows for these plugins, keyed by plugin name.
     *
     * @param string[] $pluginNames
     * @return array<string, PluginRegistry>
     */
    protected function registryRows(array $pluginNames): array
    {
        return PluginRegistry::whereIn('plugin_name', $pluginNames)->get()->keyBy('plugin_name')->all();
    }

    /**
     * Write a registry row's capability list.
     *
     * @param PluginRegistry $row
     * @param string[] $capabilities
     * @return void
     */
    protected function saveCapabilities($row, array $capabilities): void
    {
        $row->update(['capabilities' => $capabilities]);
    }

    /**
     * Capability names registered in this process, [pluginName => [names]],
     * for one plugin or all of them. Manager Core's own are only ever here.
     *
     * @param string|null $pluginName
     * @return array<string, string[]>
     */
    public function registeredCapabilityNames(?string $pluginName = null): array
    {
        $names = array_map('array_keys', $this->capabilities);

        return $pluginName === null ? $names : array_intersect_key($names, [$pluginName => true]);
    }

    /**
     * Check if a plugin has a specific capability
     *
     * @param string $pluginName
     * @param string $capability
     * @return bool
     */
    public function hasCapability($pluginName, $capability)
    {
        return isset($this->capabilities[$pluginName][$capability]);
    }

    /**
     * Call a plugin capability (lenient — returns null on missing or thrown).
     *
     * For backward compatibility, this swallows both "capability not registered"
     * AND "capability handler threw" and returns null. Callers that need to
     * distinguish should use callOrFail() (throws) or check getLastError()
     * after a null return.
     *
     * @param string $pluginName
     * @param string $capability
     * @param mixed ...$args
     * @return mixed
     */
    public function call($pluginName, $capability, ...$args)
    {
        $this->lastError = null;

        try {
            return $this->callOrFail($pluginName, $capability, ...$args);
        } catch (CapabilityNotFoundException $e) {
            $this->lastError = $e;
            Log::warning("[Manager Core] Capability '{$capability}' not found for plugin '{$pluginName}'");
            return null;
        } catch (CapabilityCallException $e) {
            $this->lastError = $e;
            Log::error("[Manager Core] Error calling {$pluginName}.{$capability}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Call a plugin capability, throwing on missing or handler errors.
     *
     * - CapabilityNotFoundException: capability is not registered for this plugin
     * - CapabilityCallException: capability handler threw (wraps original exception)
     *
     * Use this when you need to react differently to missing-vs-error, such as
     * in retry logic or when the EventBus needs to record genuine handler failures.
     *
     * @param string $pluginName
     * @param string $capability
     * @param mixed ...$args
     * @return mixed
     * @throws CapabilityNotFoundException
     * @throws CapabilityCallException
     */
    public function callOrFail($pluginName, $capability, ...$args)
    {
        if (!$this->hasCapability($pluginName, $capability)) {
            throw new CapabilityNotFoundException($pluginName, $capability);
        }

        try {
            $result = call_user_func($this->capabilities[$pluginName][$capability], ...$args);
            // L4: record actual activity (capability invoked successfully). Throttled
            // to avoid hammering the DB on hot capabilities.
            $this->touchActivity($pluginName);
            return $result;
        } catch (\Throwable $e) {
            throw new CapabilityCallException($pluginName, $capability, $e);
        }
    }

    /**
     * L4: Touch a plugin's last_seen_at on real activity (capability invocation).
     * Throttled to once per minute per plugin per process to avoid write
     * pressure on hot paths.
     */
    protected function touchActivity(string $pluginName): void
    {
        $cacheKey = 'mc_bridge_activity_' . $pluginName;

        try {
            $stamp = \Illuminate\Support\Facades\Cache::get($cacheKey);
            if ($stamp && (time() - $stamp) < 60) {
                return;
            }

            \Illuminate\Support\Facades\Cache::put($cacheKey, time(), 120);

            PluginRegistry::where('plugin_name', $pluginName)
                ->update(['last_seen_at' => now()]);
        } catch (\Throwable $e) {
            // Non-fatal — don't let activity tracking break dispatch
        }
    }

    /**
     * Get the last error from a call() that returned null
     *
     * @return \Throwable|null
     */
    public function getLastError(): ?\Throwable
    {
        return $this->lastError;
    }

    /**
     * @deprecated Use the EventBus pub/sub system instead.
     *
     * notify() was the original point-to-point notification mechanism but no
     * plugin in the ecosystem registers a 'notify' capability — every consumer
     * uses EventBus::publish() / subscribe() / subscribeHandler() now. This
     * method is kept as a no-op back-compat shim and may be removed in a
     * future release.
     *
     * Migration: replace
     *     $bridge->notify('seat-discord-pings', 'mining.tax', ['amount' => 1234])
     * with
     *     $eventBus->publish('mining.tax_created', 'mining-manager', ['amount' => 1234])
     *
     * Returns false instead of null so existing consumer code that checks the
     * return value still behaves consistently.
     *
     * @param string $pluginName
     * @param string $type
     * @param array $data
     * @return bool
     */
    public function notify($pluginName, $type, array $data)
    {
        if ($this->hasPlugin($pluginName) && $this->hasCapability($pluginName, 'notify')) {
            return $this->call($pluginName, 'notify', $type, $data);
        }

        return false;
    }

    /**
     * Publish an event through the EventBus
     *
     * Convenience method so plugins can use the bridge they already have.
     *
     * @param string $eventName e.g., 'mining.tax_created'
     * @param string $publisherPlugin e.g., 'mining-manager'
     * @param array $payload
     * @return array Results summary
     */
    public function publishEvent(string $eventName, string $publisherPlugin, array $payload = []): array
    {
        try {
            $eventBus = app(EventBus::class);

            return $eventBus->publish($eventName, $publisherPlugin, $payload);
        } catch (\Exception $e) {
            Log::error("[Manager Core] Failed to publish event: " . $e->getMessage());
            return ['dispatched' => 0, 'failed' => 0, 'errors' => [$e->getMessage()]];
        }
    }

    /**
     * Clear plugin discovery cache
     *
     * @return void
     */
    public function clearCache()
    {
        Cache::forget(self::CACHE_KEY);
        Log::info('[Manager Core] Plugin Bridge cache cleared');
    }

    /**
     * Get plugin statistics
     *
     * @return array
     */
    public function getStatistics()
    {
        $installed = array_filter($this->plugins, fn($p) => $p['installed'] ?? false);
        $active = array_filter($this->plugins, fn($p) => ($p['status'] ?? '') === 'active');

        // 6-state breakdown for the bridge dashboard's stat boxes.
        $stateCounts = [
            'full' => 0, 'partial' => 0, 'discovered' => 0,
            'standalone' => 0, 'offline' => 0, 'error' => 0,
        ];
        foreach ($this->plugins as $p) {
            $s = $p['state'] ?? 'offline';
            if (isset($stateCounts[$s])) {
                $stateCounts[$s]++;
            }
        }

        return [
            'total_plugins' => count($this->plugins),
            'installed_plugins' => count($installed),
            'active_plugins' => count($active),
            'total_capabilities' => array_sum(array_map('count', $this->capabilities)),
            'total_subscriptions' => array_sum(array_column($this->plugins, 'subscription_count')),
            'state_counts' => $stateCounts,
            'plugins' => $this->plugins,
        ];
    }
}
