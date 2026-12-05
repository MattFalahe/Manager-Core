<?php

namespace ManagerCore\Services\Ecosystem;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Reads the `ecosystem.json` a plugin ships beside its code.
 *
 * Every plugin in the suite carries that manifest: the key it registers
 * under, the topics it publishes and subscribes to, the capabilities it
 * provides and calls, and the oldest Manager Core it is meant to work with.
 * The shared ecosystem checks on GitHub read it at build time. This reads the
 * same file at run time, from the copy that was installed.
 *
 * Why the installed file is the honest source for "which Manager Core does
 * this plugin need": it arrives inside the package. An operator cannot update
 * a plugin to a version that needs more of Manager Core without that
 * version's manifest arriving in the same step, and nothing they do
 * afterwards can leave the two out of step. That matters most on a manual
 * install, where one plugin gets updated and the rest stay pinned, so nothing
 * in Composer's own resolution has a reason to complain: no plugin requires
 * Manager Core, by design.
 *
 * A plugin whose manifest is missing or unreadable is simply unknown here.
 * Nothing guesses, and nothing warns about it.
 */
class PluginManifest
{
    public const FILE = 'ecosystem.json';

    /** Manager Core's own package, which never needs reading: it knows its own version. */
    public const SELF_PACKAGE = 'mattfalahe/manager-core';

    /** Composer package type every plugin in the suite declares. */
    private const PLUGIN_TYPE = 'seat-plugin';

    /** Long enough that a healthy install touches the disk once an hour; the file only changes on a deploy. */
    private const CACHE_TTL = 3600;

    private const CACHE_PREFIX = 'mc:ecosystem_manifest:';

    /**
     * Every SeAT plugin Composer installed, apart from Manager Core itself,
     * as [package => installed version or null].
     *
     * Composer's runtime metadata is the one list that does not depend on
     * Manager Core knowing a plugin exists, which is the point: a plugin
     * missing from the hardcoded roster is exactly the one most likely to be
     * out of step.
     *
     * @return array<string, ?string>
     */
    public function installedPlugins(): array
    {
        if (!class_exists('\\Composer\\InstalledVersions')
            || !method_exists('\\Composer\\InstalledVersions', 'getInstalledPackagesByType')) {
            return [];
        }

        try {
            $packages = \Composer\InstalledVersions::getInstalledPackagesByType(self::PLUGIN_TYPE);
        } catch (\Throwable $e) {
            return [];
        }

        $plugins = [];
        foreach ((array) $packages as $package) {
            $package = (string) $package;
            if ($package === self::SELF_PACKAGE) {
                continue;
            }

            $plugins[$package] = $this->installedVersion($package);
        }

        ksort($plugins);

        return $plugins;
    }

    /**
     * The manifest a package shipped, or null when it has none.
     *
     * @return array<string, mixed>|null
     */
    public function forPackage(string $package): ?array
    {
        $path = $this->pathFor($package);
        if ($path === null) {
            return null;
        }

        // Keyed on the file's own modification time, so a deploy that changes
        // the manifest is picked up without waiting out the cache and without
        // anyone having to remember to clear it. PHP caches stat results per
        // request, so the time has to be asked for rather than remembered.
        clearstatcache(true, $path);
        $key = self::CACHE_PREFIX . md5($path . '|' . (string) @filemtime($path));

        try {
            return Cache::remember($key, self::CACHE_TTL, fn () => $this->read($path));
        } catch (\Throwable $e) {
            return $this->read($path);
        }
    }

    /**
     * The oldest Manager Core a package says it works with, and how it
     * relates to Manager Core at all.
     *
     * @return array{relation: ?string, minimum: ?string}
     */
    public function coreRequirement(string $package): array
    {
        $manifest = $this->forPackage($package);
        $core = is_array($manifest['manager_core'] ?? null) ? $manifest['manager_core'] : [];

        $relation = isset($core['relation']) && is_string($core['relation']) ? strtolower(trim($core['relation'])) : null;
        $minimum = isset($core['minimum']) && is_string($core['minimum']) ? trim($core['minimum']) : null;

        return [
            'relation' => $relation === '' ? null : $relation,
            'minimum' => $minimum === '' || $minimum === null ? null : $minimum,
        ];
    }

    /** The key a plugin registers with the bridge under, as its own manifest names it. */
    public function pluginKey(string $package): ?string
    {
        $manifest = $this->forPackage($package);
        $key = $manifest['plugin'] ?? null;

        return is_string($key) && trim($key) !== '' ? trim($key) : null;
    }

    public function installedVersion(string $package): ?string
    {
        if (!class_exists('\\Composer\\InstalledVersions')) {
            return null;
        }

        try {
            if (!\Composer\InstalledVersions::isInstalled($package)) {
                return null;
            }

            $version = \Composer\InstalledVersions::getPrettyVersion($package);

            return is_string($version) && $version !== '' ? $version : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Where the manifest of an installed package sits, or null when the
     * package is not installed, has no install path Composer can name, or
     * shipped no manifest.
     */
    public function pathFor(string $package): ?string
    {
        if (!class_exists('\\Composer\\InstalledVersions')
            || !method_exists('\\Composer\\InstalledVersions', 'getInstallPath')) {
            return null;
        }

        try {
            if (!\Composer\InstalledVersions::isInstalled($package)) {
                return null;
            }

            $root = \Composer\InstalledVersions::getInstallPath($package);
        } catch (\Throwable $e) {
            return null;
        }

        if (!is_string($root) || $root === '') {
            return null;
        }

        $path = rtrim($root, '/\\') . DIRECTORY_SEPARATOR . self::FILE;

        return is_file($path) && is_readable($path) ? $path : null;
    }

    /** @return array<string, mixed>|null */
    protected function read(string $path): ?array
    {
        try {
            $raw = file_get_contents($path);
            if ($raw === false) {
                return null;
            }

            $manifest = json_decode($raw, true);

            return is_array($manifest) ? $manifest : null;
        } catch (\Throwable $e) {
            Log::debug('[Manager Core] Could not read a plugin manifest at ' . $path . ': ' . $e->getMessage());

            return null;
        }
    }
}
