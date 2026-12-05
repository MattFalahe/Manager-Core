<?php

namespace ManagerCore;

use Illuminate\Support\Facades\Log;
use ManagerCore\Services\Ecosystem\Handshakes;

/**
 * The handshake between a plugin and Manager Core.
 *
 * A plugin announces itself once, anywhere in its service provider's boot():
 *
 *     if (class_exists(\ManagerCore\Ecosystem::class)) {
 *         \ManagerCore\Ecosystem::announce('structure-manager');
 *     }
 *
 * Guard on this class rather than on ManagerCore: a Manager Core older than
 * the handshake has no Ecosystem class, and the call then does nothing.
 *
 * Manager Core works out everything else: the installed version from
 * Composer, the oldest Manager Core the plugin needs from the ecosystem.json
 * it ships, the capabilities it registered in this process, and which kind of
 * process this is. The snapshot is taken once every provider has booted, so
 * where the call sits in boot() makes no difference to what is recorded.
 *
 * The second argument is only for what Manager Core cannot work out for
 * itself:
 *
 *     \ManagerCore\Ecosystem::announce('structure-manager', [
 *         'version'       => '2.1.0', // when Composer can't name it, as on a path install
 *         'requires_core' => '1.3.0', // when the minimum depends on what is switched on
 *     ]);
 *
 * Never throws, never blocks a boot. Writes are throttled per plugin and
 * process kind, and happen at once when what the plugin reports changes.
 */
class Ecosystem
{
    /**
     * @param string $plugin The key the plugin registers its capabilities under
     * @param array{version?: string, requires_core?: string} $details
     */
    public static function announce(string $plugin, array $details = []): void
    {
        try {
            app(Handshakes::class)->announce($plugin, $details);
        } catch (\Throwable $e) {
            Log::debug("[Manager Core] Ecosystem::announce('{$plugin}') was not recorded: " . $e->getMessage());
        }
    }
}
