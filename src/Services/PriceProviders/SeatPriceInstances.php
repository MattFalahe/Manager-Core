<?php

namespace ManagerCore\Services\PriceProviders;

use Illuminate\Support\Facades\Log;

/**
 * The price providers an admin set up in seat-prices, under SeAT's Settings,
 * Price Provider Settings.
 *
 * seat-prices calls each one an instance: a backend (Goonpraisal, Fuzzwork,
 * SeAT's own market prices) with its configuration, such as the market and
 * the side. Plugins ask for prices by its ID. It has no default one, so
 * somebody always has to pick.
 *
 * seat-prices is optional. Without it every answer here is empty.
 */
class SeatPriceInstances
{
    private const MODEL = 'RecursiveTree\Seat\PricesCore\Models\PriceProviderInstance';

    /** The hub regions a Fuzzwork provider is usually set to. */
    private const REGIONS = [
        10000002 => 'The Forge',
        10000030 => 'Heimatar',
        10000032 => 'Sinq Laison',
        10000042 => 'Metropolis',
        10000043 => 'Domain',
    ];

    /** Janice's own market numbers, as its seat-prices backend offers them. */
    private const JANICE_MARKETS = [2 => 'Jita 4-4', 3 => 'R1O-GN', 6 => 'NPC', 114 => 'MJ-5F9', 115 => 'Amarr'];

    private const SEAT_PRICE_TYPES = [
        'adjusted_price' => 'CCP\'s adjusted price',
        'average_prices' => 'CCP\'s average price',
        'average' => 'average from market history',
        'highest' => 'highest price',
        'lowest' => 'lowest price',
        'sell_price' => 'sell price',
        'buy_price' => 'buy price',
    ];

    public static function installed(): bool
    {
        return class_exists(self::MODEL);
    }

    /**
     * Every provider set up in seat-prices, by name.
     *
     * @return array<int, array{id: int, name: string, backend: string, description: string}>
     */
    public static function all(): array
    {
        $instances = [];

        foreach (static::rows() as $row) {
            $backend = (string) $row->backend;
            $instances[(int) $row->id] = [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'backend' => $backend,
                'description' => static::describe($backend, is_array($row->configuration) ? $row->configuration : []),
            ];
        }

        uasort($instances, fn (array $a, array $b) => strnatcasecmp($a['name'], $b['name']));

        return $instances;
    }

    /** Why prices can't be asked for through these, or null when they can. */
    public static function problemWith(?SeatPriceChoice $choice): ?string
    {
        if (!static::installed()) {
            return 'seat-prices is not installed';
        }

        if ($choice === null) {
            return 'no SeAT price provider is picked in Settings';
        }

        $instances = static::all();
        foreach (array_unique([$choice->sellId, $choice->buyId]) as $id) {
            if (!isset($instances[$id])) {
                return "SeAT price provider #{$id} no longer exists";
            }

            if (!static::backendInstalled($instances[$id]['backend'])) {
                return "the plugin behind SeAT price provider '{$instances[$id]['name']}' is not installed";
            }
        }

        return null;
    }

    /** "SeAT (Tenerifis Sell + Tenerifis Buy)", sell first, for wherever a provider is named. */
    public static function label(SeatPriceChoice $choice): string
    {
        $instances = static::all();
        $name = fn (int $id) => $instances[$id]['name'] ?? "#{$id}";

        return 'SeAT (' . $name($choice->sellId) . ($choice->isSingle() ? '' : ' + ' . $name($choice->buyId)) . ')';
    }

    /**
     * Where a provider takes its price from, read from its configuration:
     * "Goonpraisal, UALX-3, lowest sell".
     *
     * Only the settings named here are read. Some backends keep an API key
     * beside them, which must never reach a page.
     */
    public static function describe(string $backend, array $configuration): string
    {
        switch ($backend) {
            case 'seat_prices_core_seat_prices_provider':
                $type = (string) ($configuration['price_type'] ?? '');

                return 'SeAT\'s market prices, ' . (self::SEAT_PRICE_TYPES[$type] ?? ($type !== '' ? $type : 'price type not set'));

            case 'recursivetree/seat-prices-evepraisal':
                $host = (string) (parse_url((string) ($configuration['evepraisal_instance'] ?? ''), PHP_URL_HOST) ?: '');
                $source = $host === 'appraise.gnf.lt' ? 'Goonpraisal' : ($host !== '' ? $host : 'EvePraisal');
                // The backend asks for Jita when a provider saved before it had the field names no market.
                $market = (string) ($configuration['market'] ?? 'jita');

                return "{$source}, " . ucfirst($market) . ', ' . self::orderFigure($configuration);

            case 'cryptatech/seat-prices-fuzzwork':
                $region = (int) ($configuration['region'] ?? 0);

                return 'Fuzzwork, ' . (self::REGIONS[$region] ?? "region {$region}") . ', ' . self::orderFigure($configuration);

            case 'cryptatech/seat-prices-janice':
                $market = (int) ($configuration['region'] ?? 0);

                return 'Janice, ' . (self::JANICE_MARKETS[$market] ?? "market {$market}") . ', '
                    . self::janiceFigure((string) ($configuration['price_type'] ?? ''));

            default:
                return static::backendLabel($backend);
        }
    }

    /** "lowest sell", from the side and figure the order book backends share. */
    private static function orderFigure(array $configuration): string
    {
        $side = !empty($configuration['is_buy']) ? 'buy' : 'sell';
        $figure = match ((string) ($configuration['variant'] ?? '')) {
            'min' => 'lowest',
            'max' => 'highest',
            'avg' => 'average',
            'median' => 'median',
            default => 'percentile',
        };

        return "{$figure} {$side}";
    }

    /** "5-day median sell" from sell5. */
    private static function janiceFigure(string $type): string
    {
        if (!preg_match('/^(buy|sell|split)(5|30)?$/', $type, $parts)) {
            return $type !== '' ? $type : 'price type not set';
        }

        return isset($parts[2]) ? "{$parts[2]}-day median {$parts[1]}" : $parts[1];
    }

    /** @return iterable<object> rows with id, name, backend and configuration */
    protected static function rows(): iterable
    {
        if (!static::installed()) {
            return [];
        }

        try {
            return (self::MODEL)::all();
        } catch (\Throwable $e) {
            // Its table isn't there until seat-prices has migrated.
            Log::warning('[Manager Core] Could not read the providers set up in seat-prices: ' . $e->getMessage());

            return [];
        }
    }

    protected static function backendInstalled(string $backend): bool
    {
        // Read as one array: the keys have slashes and belong to other plugins, so a dotted lookup could miss.
        return isset(((array) config('priceproviders.backends', []))[$backend]);
    }

    protected static function backendLabel(string $backend): string
    {
        $key = ((array) config('priceproviders.backends', []))[$backend]['label'] ?? null;
        $label = is_string($key) && function_exists('trans') ? trans($key) : null;

        return is_string($label) && $label !== '' ? $label : $backend;
    }
}
