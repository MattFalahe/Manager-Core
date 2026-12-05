<?php

namespace ManagerCore\Services\Watchdog\Checks;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use ManagerCore\Models\Market;
use ManagerCore\Services\PricingService;
use ManagerCore\Services\Watchdog\WatchdogCheck;

/**
 * Alert when the fallback provider has been standing in for a market's own
 * provider long enough that it is no longer a blip.
 *
 * The fallback chain exists so a provider having a bad hour does not leave a
 * plugin with no price, and it does its job silently. That silence is also
 * how a permanently broken market hides: prices keep arriving, every page
 * shows a number, and the only trace is the `strategy` each row was stored
 * with. An operator who picked Goonpraisal for their nullsec hub can be
 * served Fuzzwork's Jita-adjacent figures for weeks without a single error
 * anywhere.
 *
 * So this compares, per enabled market, the newest price stored by the
 * market's own provider against the newest stored by anything else. When the
 * market's own provider has produced nothing for hours while another keeps
 * answering, the fallback is not covering a blip any more, it is the service.
 *
 * A price row is unique per type, market and side, so a fallback that covered
 * every type the market was asked for leaves no trace of the market's own
 * provider at all. Both shapes read the same way here: what is stored, and
 * which provider stored it.
 *
 * `provider_unavailable` catches the provider that reports itself unavailable
 * or fails a refresh outright. This catches the case where nothing reports
 * anything: the provider answers, just never with a price for this market.
 */
class PriceFallbackPersistingCheck implements WatchdogCheck
{
    /** How long the market's own provider must have been silent. Two missed four-hour cycles. */
    private const PERSIST_HOURS = 8;

    public function name(): string { return 'price_fallback_persisting'; }
    public function label(): string { return 'Fallback provider is standing in'; }
    public function description(): string
    {
        return 'Alerts when an enabled market\'s own provider has stored no price for more than ' . self::PERSIST_HOURS
            . ' hours while another provider keeps answering for it. The fallback chain is meant to cover a bad hour; when it '
            . 'covers days, the prices plugins read are not from the market the operator configured.';
    }

    public function run(): ?array
    {
        try {
            if (!Schema::hasTable('manager_core_market_prices')) {
                return null;
            }

            $markets = Market::getEffectiveMarkets(true);
            if (empty($markets)) {
                return null;
            }

            $newest = $this->newestPerMarketAndStrategy(array_keys($markets));
            $cutoff = Carbon::now()->subHours(self::PERSIST_HOURS);

            $findings = [];
            $standIns = [];

            foreach ($markets as $key => $config) {
                // Same fail-safe as PricingService uses when a market carries no
                // provider of its own, so this reads the market the same way the
                // refresh does.
                $own = strtolower(trim((string) ($config['provider'] ?? 'fuzzwork'))) ?: 'fuzzwork';

                $ownNewest = null;
                $otherNewest = null;
                $otherProvider = null;

                foreach ($newest[$key] ?? [] as $strategy => $storedAt) {
                    $provider = PricingService::STRATEGY_PROVIDERS[$strategy] ?? null;
                    if ($provider === null) {
                        continue; // a strategy from a build we do not know: say nothing rather than guess
                    }

                    if ($provider === $own) {
                        $ownNewest = $ownNewest === null || $storedAt->gt($ownNewest) ? $storedAt : $ownNewest;
                        continue;
                    }

                    if ($otherNewest === null || $storedAt->gt($otherNewest)) {
                        $otherNewest = $storedAt;
                        $otherProvider = $provider;
                    }
                }

                // Nothing has answered for this market at all: that is the price
                // cron's problem, not the fallback's.
                if ($otherNewest === null || $otherNewest->lt($cutoff)) {
                    continue;
                }

                if ($ownNewest !== null && $ownNewest->gte($cutoff)) {
                    continue;
                }

                $name = (string) ($config['name'] ?? $key);
                $ownLabel = PricingService::PROVIDER_LABELS[$own] ?? ucfirst($own);
                $standInLabel = PricingService::PROVIDER_LABELS[$otherProvider] ?? ucfirst((string) $otherProvider);
                // A price row is unique per type, market and side, so a
                // fallback that covered every type overwrote the market's own
                // prices rather than sitting beside them. Hence "nothing
                // stored" rather than "never stored": what is read here is
                // what is there now.
                $since = $ownNewest === null
                    ? 'has nothing stored there now'
                    : 'last stored a price there ' . (int) $ownNewest->diffInHours(Carbon::now()) . 'h ago';

                $findings[] = "{$name}: {$ownLabel} {$since}, and {$standInLabel} has been answering instead.";
                $standIns[$standInLabel] = true;
            }

            if (empty($findings)) {
                return null;
            }

            return [
                'title' => count($findings) === 1 ? 'A market is being priced by its fallback' : 'Markets are being priced by their fallback',
                'message' => implode(' ', $findings)
                    . ' Plugins reading those markets are being served someone else\'s book. Test the market\'s own provider '
                    . 'on the Markets page, and check its credentials at MC > Settings > Pricing. See Diagnostics > Price '
                    . 'Providers for what each provider can price where.',
                'severity' => 'warning',
                'context' => [
                    'markets_on_fallback' => count($findings),
                    'standing_in' => implode(', ', array_keys($standIns)),
                    'silent_for_hours' => self::PERSIST_HOURS,
                ],
            ];
        } catch (\Throwable $e) {
            Log::warning('[MC Watchdog] PriceFallbackPersistingCheck error: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * The newest stored price per market and per strategy, for these markets.
     *
     * One grouped query rather than a pair per market: the prices table is
     * indexed on `market`, and a 5-minute check has no business running a
     * dozen aggregates.
     *
     * @param string[] $marketKeys
     * @return array<string, array<string, Carbon>>
     */
    protected function newestPerMarketAndStrategy(array $marketKeys): array
    {
        $rows = DB::table('manager_core_market_prices')
            ->whereIn('market', $marketKeys)
            ->groupBy('market', 'strategy')
            ->get([DB::raw('market'), DB::raw('strategy'), DB::raw('MAX(updated_at) as newest')]);

        $newest = [];
        foreach ($rows as $row) {
            if (empty($row->newest)) {
                continue;
            }
            $newest[(string) $row->market][(string) $row->strategy] = Carbon::parse($row->newest);
        }

        return $newest;
    }
}
