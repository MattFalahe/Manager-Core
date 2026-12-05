<?php

namespace ManagerCore\Services\Watchdog\Checks;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use ManagerCore\Models\Market;
use ManagerCore\Models\PricingPreference;
use ManagerCore\Services\PricingService;
use ManagerCore\Services\Watchdog\WatchdogCheck;

/**
 * Alert when a plugin's registered pricing preference cannot be served.
 *
 * A consumer plugin registers the market and price type it wants once, at
 * boot, and then reads through Manager Core and trusts the answer. Nothing
 * tells it, or the operator, when the arrangement behind that answer has
 * stopped holding:
 *
 *   - the market in the preference was turned off on the Markets page, so
 *     the scheduled refresh skips it and the plugin reads whatever was last
 *     stored, for ever
 *   - the market was deleted, so the preference names a place Manager Core
 *     no longer has
 *   - the plugin's provider override cannot price that market, so its reads
 *     quietly fall back to the market's own provider instead of the one the
 *     operator chose
 *
 * None of these is an error anywhere: every read succeeds and returns a
 * number. That is exactly why it needs saying out loud.
 *
 * Why the provider question is asked through PricingService rather than
 * worked out here: `variantPlaceReason()` is what the override read path
 * itself goes by, so an alert that asked anything else could disagree with
 * what the plugin is actually served.
 */
class PricingPreferenceUnservedCheck implements WatchdogCheck
{
    public function name(): string { return 'pricing_preference_unserved'; }
    public function label(): string { return 'Pricing preference cannot be served'; }
    public function description(): string
    {
        return 'Alerts when a plugin\'s registered pricing preference points at a market that is turned off or gone, or '
            . 'carries a provider override that cannot price that market. Every read still succeeds in these cases, so '
            . 'nothing else reports them: the plugin just shows prices from somewhere other than where the operator meant.';
    }

    public function run(): ?array
    {
        try {
            if (!Schema::hasTable('manager_core_pricing_preferences')) {
                return null;
            }

            $enabledMarkets = Market::getEffectiveMarkets(true);
            $allMarkets = Market::getEffectiveMarkets(false);
            $roster = (array) config('manager-core.bridge.compatible_plugins', []);
            $pricing = app(PricingService::class);

            $findings = [];
            $plugins = [];

            foreach (PricingPreference::all() as $pref) {
                $plugin = (string) $pref->plugin_key;

                // A row left behind by a plugin that has been uninstalled is
                // not a fault to alert on; the stale-subscription cleanup owns
                // that. Only skip when we can prove the plugin is gone, which
                // is when it is on the roster and its class does not load.
                $class = $roster[$plugin]['class'] ?? null;
                if ($class !== null && !class_exists($class)) {
                    continue;
                }

                $label = (string) ($roster[$plugin]['name'] ?? $plugin);
                $market = (string) $pref->market;

                if (!isset($allMarkets[$market])) {
                    $findings[] = "{$label} asks for prices at '{$market}', which Manager Core no longer has.";
                    $plugins[$plugin] = true;
                    continue;
                }

                if (!isset($enabledMarkets[$market])) {
                    $findings[] = "{$label} asks for prices at " . ($allMarkets[$market]['name'] ?? $market)
                        . ', which is turned off, so its prices stopped being refreshed and it reads whatever was stored last.';
                    $plugins[$plugin] = true;
                    continue;
                }

                $override = strtolower(trim((string) ($pref->provider_override ?? '')));
                if ($override === '') {
                    continue;
                }

                $reason = $pricing->variantPlaceReason($override, $market);
                if ($reason !== null) {
                    $providerLabel = PricingService::PROVIDER_LABELS[$override] ?? ucfirst($override);
                    $findings[] = "{$label} is set to read " . ($enabledMarkets[$market]['name'] ?? $market)
                        . " through {$providerLabel}, which cannot price it: {$reason} It reads the market's own prices instead.";
                    $plugins[$plugin] = true;
                }
            }

            if (empty($findings)) {
                return null;
            }

            return [
                'title' => count($findings) === 1 ? 'A pricing preference cannot be served' : 'Pricing preferences cannot be served',
                'message' => implode(' ', $findings)
                    . ' Fix them at MC > Settings > Pricing Preferences, or re-enable the market on the Markets page. '
                    . 'See Diagnostics > Price Providers for what each provider can price where.',
                'severity' => 'warning',
                'context' => [
                    'unserved_count' => count($findings),
                    'plugins_affected' => implode(', ', array_keys($plugins)),
                ],
            ];
        } catch (\Throwable $e) {
            Log::warning('[MC Watchdog] PricingPreferenceUnservedCheck error: ' . $e->getMessage());

            return null;
        }
    }
}
