<?php

namespace ManagerCore\Services\PriceProviders;

use Illuminate\Support\Facades\Log;
use ManagerCore\Models\Market;
use ManagerCore\Models\MarketPrice;
use ManagerCore\Models\PriceHistory;
use ManagerCore\Models\Setting;

/**
 * Prices through the providers an admin set up in seat-prices.
 *
 * Each of those gives one price per item for the market and side it was set
 * up with, whatever market is asked about here, so the pair picked decides
 * what comes back (see SeatPriceChoice). An admin picks a pair for a plugin
 * on Pricing Preferences. Without one it is the pair picked in Settings,
 * which a market already set to SeAT and Test Appraisal use.
 */
class SeatPriceProvider implements PriceProviderInterface
{
    use ReportsFetchFailures;

    /** Where Settings keeps its pair. */
    public const SETTING = 'pricing.seat_provider';

    public const STRATEGY = 'seat-price-provider';

    private const MANAGER = 'RecursiveTree\Seat\PricesCore\Contracts\IPriceProviderManager';

    /**
     * Items per request. Most backends send the whole list in one request,
     * Fuzzwork's in the address itself, and one that fails loses the list.
     */
    private const BATCH_SIZE = 200;
    private const INTER_BATCH_PAUSE_USEC = 500000;

    private ?SeatPriceChoice $choice;

    public function __construct(?SeatPriceChoice $choice = null)
    {
        $this->choice = $choice ?? static::choiceInSettings();
    }

    public function getPrices(array $typeIds, string $market, bool $persist = true): array
    {
        $this->resetFetchFailures();

        $typeIds = array_values(array_unique(array_map('intval', $typeIds)));
        $out = array_fill_keys($typeIds, null);

        if (empty($typeIds)) {
            return $out;
        }

        $problem = $this->problem();
        if ($problem !== null) {
            Log::warning("[Manager Core] SeAT's prices were not asked for '{$market}': {$problem}");
            $this->recordFetchFailure($typeIds, ucfirst($problem), false, Market::STATUS_NO_PROVIDER);

            return $out;
        }

        $label = $this->getName();
        Log::info("[Manager Core] Fetching " . count($typeIds) . " types through {$label} for '{$market}'" . ($persist ? '' : ' (not stored under the market)'));

        foreach (array_chunk($typeIds, self::BATCH_SIZE) as $index => $batch) {
            if ($index > 0) {
                $this->pause(self::INTER_BATCH_PAUSE_USEC);
            }

            // Both sides or neither: with one request failing, a fresh sell
            // price beside an old buy price would make a midpoint of the two.
            try {
                $sell = $this->ask($this->choice->sellId, $batch);
                $buy = $this->choice->isSingle() ? $sell : $this->ask($this->choice->buyId, $batch);
            } catch (\Throwable $e) {
                Log::warning("[Manager Core] {$label} could not price " . count($batch) . " type(s) for '{$market}': " . $e->getMessage());
                $this->recordFetchFailure($batch, "{$label}: " . $e->getMessage(), true, Market::STATUS_PROVIDER_DOWN);
                continue;
            }

            foreach ($batch as $typeId) {
                $stats = ['buy' => self::stats($buy[$typeId] ?? null), 'sell' => self::stats($sell[$typeId] ?? null)];
                if ($stats['buy'] === null && $stats['sell'] === null) {
                    continue;
                }

                $out[$typeId] = $stats;
                if ($persist) {
                    $this->store($typeId, $market, $stats);
                }
            }
        }

        return $out;
    }

    public function getName(): string
    {
        return $this->choice === null ? 'SeAT Price Provider' : SeatPriceInstances::label($this->choice);
    }

    public function isAvailable(): bool
    {
        return $this->problem() === null;
    }

    /** The pair picked in Settings, or in the environment while Settings has none. */
    public static function choiceInSettings(): ?SeatPriceChoice
    {
        return SeatPriceChoice::fromPair(Setting::get(self::SETTING))
            ?? SeatPriceChoice::fromPair(config('manager-core.pricing.seat_provider'));
    }

    /** Why nothing can be asked for, or null when it can. */
    public function problem(): ?string
    {
        return SeatPriceInstances::problemWith($this->choice);
    }

    /**
     * One provider's price for each type, for a single unit. seat-prices
     * writes the prices into the items and throws when its backend fails.
     *
     * @param int[] $typeIds
     * @return array<int, float|null>
     */
    protected function ask(int $instanceId, array $typeIds): array
    {
        $items = collect($typeIds)->map(fn (int $typeId) => new PriceableItem($typeId, 1));

        app(self::MANAGER)->getPrices($instanceId, $items);

        return $items->mapWithKeys(fn (PriceableItem $item) => [$item->getTypeID() => $item->getPrice()])->all();
    }

    /**
     * One price as a side's stats, the same in every figure, since a plugin
     * may read any of them. Zero is how the backends say nobody trades it.
     */
    private static function stats(?float $price): ?array
    {
        if ($price === null || $price <= 0) {
            return null;
        }

        return [
            'min' => $price,
            'max' => $price,
            'avg' => $price,
            'median' => $price,
            'percentile' => $price,
            'stddev' => 0.0,
            'volume' => 0,
            'order_count' => 0,
            'strategy' => self::STRATEGY,
            'updated_at' => now()->toIso8601String(),
        ];
    }

    /** Store a type's prices as the market's own. A side with no price keeps its last one. */
    protected function store(int $typeId, string $market, array $stats): void
    {
        foreach (['buy', 'sell'] as $side) {
            if ($stats[$side] === null) {
                continue;
            }

            $price = $stats[$side]['min'];
            MarketPrice::updateOrCreate(
                ['type_id' => $typeId, 'market' => $market, 'price_type' => $side],
                [
                    'price_min' => $price,
                    'price_max' => $price,
                    'price_avg' => $price,
                    'price_median' => $price,
                    'price_percentile' => $price,
                    'price_stddev' => 0,
                    'volume' => 0,
                    'order_count' => 0,
                    'strategy' => self::STRATEGY,
                    'updated_at' => now(),
                ]
            );
        }

        $buy = $stats['buy']['min'] ?? 0.0;
        $sell = $stats['sell']['min'] ?? 0.0;
        PriceHistory::recordDay($typeId, $market, $buy, $buy, $sell, $sell);
    }

    protected function pause(int $microseconds): void
    {
        usleep($microseconds);
    }
}
