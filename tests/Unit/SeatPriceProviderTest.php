<?php

namespace ManagerCore\Tests\Unit;

use ManagerCore\Models\Market;
use ManagerCore\Services\PriceProviders\SeatPriceChoice;
use ManagerCore\Services\PriceProviders\SeatPriceInstances;
use ManagerCore\Services\PriceProviders\SeatPriceProvider;
use ManagerCore\Services\PricingService;
use ManagerCore\Tests\ArrayLog;
use PHPUnit\Framework\TestCase;

/**
 * A seat-prices provider gives one price, for the market and side it was set
 * up with, so a plugin is given two: one fills its sell prices and one its
 * buy prices.
 */
class SeatPriceProviderTest extends TestCase
{
    private const FIGURES = ['min', 'max', 'avg', 'median', 'percentile'];

    protected function setUp(): void
    {
        ArrayLog::$lines = [];
    }

    /**
     * The real source, with seat-prices and the tables replaced.
     *
     * @param array<int, array<int, float|null>|string> $prices by provider and type; a string is what its backend throws
     */
    private static function source(?SeatPriceChoice $choice, array $prices = [], ?string $problem = null): SeatPriceProvider
    {
        return new class ($choice ?? new SeatPriceChoice(1, 1), $prices, $problem) extends SeatPriceProvider {
            public array $asked = [];
            public array $stored = [];
            public int $paused = 0;

            public function __construct(SeatPriceChoice $choice, private array $prices, private ?string $problem)
            {
                parent::__construct($choice);
            }

            public function problem(): ?string
            {
                return $this->problem;
            }

            protected function ask(int $instanceId, array $typeIds): array
            {
                $this->asked[] = [$instanceId, $typeIds];
                if (is_string($this->prices[$instanceId] ?? null)) {
                    throw new \RuntimeException($this->prices[$instanceId]);
                }

                return array_intersect_key($this->prices[$instanceId] ?? [], array_flip($typeIds)) + array_fill_keys($typeIds, 0.0);
            }

            protected function store(int $typeId, string $market, array $stats): void
            {
                $this->stored[] = [$typeId, $market];
            }

            protected function pause(int $microseconds): void
            {
                $this->paused++;
            }
        };
    }

    /** The providers set up in seat-prices on a server, with a backend whose plugin was removed. */
    private static function instances(array $rows, array $backends = ['recursivetree/seat-prices-evepraisal']): SeatPriceInstances
    {
        $instances = new class extends SeatPriceInstances {
            public static array $rows = [];
            public static array $backends = [];

            public static function installed(): bool
            {
                return true;
            }

            protected static function rows(): iterable
            {
                return static::$rows;
            }

            protected static function backendInstalled(string $backend): bool
            {
                return in_array($backend, static::$backends, true);
            }
        };
        $instances::$rows = array_map(fn (array $row) => (object) ($row + ['backend' => 'recursivetree/seat-prices-evepraisal', 'configuration' => []]), $rows);
        $instances::$backends = $backends;

        return $instances;
    }

    public function test_each_side_comes_from_the_provider_picked_for_it(): void
    {
        $source = self::source(new SeatPriceChoice(9, 8), [9 => [34 => 5.1], 8 => [34 => 4.2]]);
        $prices = $source->getPrices([34], 'jita', false);

        foreach (self::FIGURES as $figure) {
            $this->assertSame(5.1, $prices[34]['sell'][$figure], $figure);
            $this->assertSame(4.2, $prices[34]['buy'][$figure], $figure);
        }
        $this->assertSame([[9, [34]], [8, [34]]], $source->asked);
        $this->assertSame('seat', PricingService::STRATEGY_PROVIDERS[$prices[34]['sell']['strategy']]);
    }

    public function test_one_provider_fills_both_sides_and_is_asked_once(): void
    {
        $source = self::source(new SeatPriceChoice(1, 1), [1 => [34 => 5.1]]);
        $prices = $source->getPrices([34, 34], 'jita', false);

        $this->assertSame(5.1, $prices[34]['sell']['min']);
        $this->assertSame(5.1, $prices[34]['buy']['max']);
        $this->assertCount(1, $source->asked);
    }

    public function test_an_item_nobody_trades_has_no_price_and_is_no_failure(): void
    {
        $source = self::source(new SeatPriceChoice(9, 8), [9 => [34 => 5.1, 35 => 0.0, 36 => null], 8 => [34 => 0.0]]);
        $prices = $source->getPrices([34, 35, 36], 'jita');

        $this->assertNull($prices[34]['buy']);
        $this->assertSame(5.1, $prices[34]['sell']['min']);
        $this->assertNull($prices[35]);
        $this->assertNull($prices[36]);
        $this->assertSame([], $source->lastFetchFailures()['type_ids']);
        $this->assertSame([[34, 'jita']], $source->stored);
    }

    /** A fresh sell beside a buy from the last refresh would make a midpoint of two different moments. */
    public function test_a_provider_that_fails_takes_the_other_side_of_the_request_with_it(): void
    {
        $source = self::source(new SeatPriceChoice(9, 8), [9 => [34 => 5.1], 8 => 'Could not connect']);

        $this->assertSame([34 => null], $source->getPrices([34], 'jita'));
        $failed = $source->lastFetchFailures();
        $this->assertSame([34], $failed['type_ids']);
        $this->assertTrue($failed['retryable']);
        $this->assertSame(Market::STATUS_PROVIDER_DOWN, $failed['status']);
        $this->assertStringContainsString('Could not connect', $failed['error']);
        $this->assertSame([], $source->stored);
    }

    public function test_a_long_list_goes_out_in_parts_with_a_pause_between(): void
    {
        $types = range(1, 450);
        $source = self::source(new SeatPriceChoice(1, 1), [1 => array_fill_keys($types, 2.0)]);

        $this->assertCount(450, array_filter($source->getPrices($types, 'jita', false)));
        $this->assertSame([200, 200, 50], array_map(fn (array $asked) => count($asked[1]), $source->asked));
        $this->assertSame(2, $source->paused);
        $this->assertSame([], $source->stored);
    }

    public function test_nothing_is_asked_while_the_providers_cannot_answer(): void
    {
        $source = self::source(new SeatPriceChoice(9, 8), [], 'SeAT price provider #8 no longer exists');

        $this->assertFalse($source->isAvailable());
        $this->assertSame([34 => null], $source->getPrices([34], 'jita'));
        $this->assertSame([], $source->asked);
        $failed = $source->lastFetchFailures();
        $this->assertFalse($failed['retryable']);
        $this->assertSame(Market::STATUS_NO_PROVIDER, $failed['status']);
        $this->assertSame('SeAT price provider #8 no longer exists', $failed['error']);
    }

    public function test_the_key_carries_the_pair_and_reads_back(): void
    {
        $this->assertSame('seat:9+8', SeatPriceChoice::of(9, 8)->key());
        $this->assertSame('seat:9', SeatPriceChoice::of(9, null)->key());
        $this->assertSame('seat:9', SeatPriceChoice::of(9, 9)->key());
        $this->assertNull(SeatPriceChoice::of(null, 8));
        $this->assertNull(SeatPriceChoice::of(0, 0));

        $choice = SeatPriceChoice::fromKey(' SEAT:9+8 ');
        $this->assertSame([9, 8], [$choice->sellId, $choice->buyId]);
        $this->assertTrue(SeatPriceChoice::fromKey('seat:7')->isSingle());

        foreach (['seat', 'seat:', 'seat:0', 'seat:9+', 'seat:9+8+7', 'seat:goonpraisal', 'janice', ''] as $other) {
            $this->assertNull(SeatPriceChoice::fromKey($other), $other);
        }
    }

    /** The kept prices' provider column is 16 characters wide and the table already exists. */
    public function test_a_pair_too_long_to_keep_is_known_before_it_is_saved(): void
    {
        $this->assertTrue(SeatPriceChoice::of(99999, 99999)->fits());
        $this->assertTrue(SeatPriceChoice::of(99999, 88888)->fits());
        $this->assertFalse(SeatPriceChoice::of(100000, 88888)->fits());
    }

    /** Settings held an empty value or nothing before a pair could be picked there. */
    public function test_settings_without_a_pair_pick_nothing(): void
    {
        foreach ([null, '', 'fuzzwork', '0', [], '9 8'] as $stored) {
            $this->assertNull(SeatPriceChoice::fromPair($stored));
        }
        $this->assertSame('9+8', SeatPriceChoice::fromPair('9+8')->pair());
        $this->assertSame('9', SeatPriceChoice::fromPair(9)->pair());
    }

    /** @dataProvider configurations */
    public function test_a_provider_is_described_by_its_source_market_and_side(string $expected, string $backend, array $configuration): void
    {
        $this->assertSame($expected, SeatPriceInstances::describe($backend, $configuration));
    }

    public static function configurations(): array
    {
        $evepraisal = 'recursivetree/seat-prices-evepraisal';
        $goonpraisal = ['evepraisal_instance' => 'https://appraise.gnf.lt/', 'timeout' => 5];

        return [
            ['Goonpraisal, UALX-3, lowest sell', $evepraisal, $goonpraisal + ['is_buy' => false, 'variant' => 'min', 'market' => 'UALX-3']],
            ['Goonpraisal, UALX-3, highest buy', $evepraisal, $goonpraisal + ['is_buy' => true, 'variant' => 'max', 'market' => 'UALX-3']],
            ['Goonpraisal, Jita, lowest sell', $evepraisal, $goonpraisal + ['is_buy' => false, 'variant' => 'min']],
            ['evepraisal.example.com, Amarr, median buy', $evepraisal, ['evepraisal_instance' => 'https://evepraisal.example.com', 'is_buy' => '1', 'variant' => 'median', 'market' => 'amarr']],
            ['SeAT\'s market prices, CCP\'s adjusted price', 'seat_prices_core_seat_prices_provider', ['price_type' => 'adjusted_price']],
            ['Fuzzwork, The Forge, percentile sell', 'cryptatech/seat-prices-fuzzwork', ['region' => '10000002', 'is_buy' => false, 'variant' => 'percentile']],
            ['Fuzzwork, region 10000060, lowest sell', 'cryptatech/seat-prices-fuzzwork', ['region' => 10000060, 'is_buy' => false, 'variant' => 'min']],
            ['Janice, Jita 4-4, 5-day median sell', 'cryptatech/seat-prices-janice', ['region' => 2, 'price_type' => 'sell5', 'apikey' => 'secret']],
            ['Janice, Jita 4-4, split', 'cryptatech/seat-prices-janice', ['region' => '2', 'price_type' => 'split', 'apikey' => 'secret']],
            ['someone/else', 'someone/else', ['apikey' => 'secret']],
        ];
    }

    public function test_what_is_missing_is_named(): void
    {
        $instances = self::instances([
            ['id' => 9, 'name' => 'Tenerifis Sell'],
            ['id' => 8, 'name' => 'Tenerifis Buy'],
            ['id' => 4, 'name' => 'Old one', 'backend' => 'removed/backend'],
        ]);

        $this->assertNull($instances::problemWith(SeatPriceChoice::of(9, 8)));
        $this->assertSame('SeAT price provider #7 no longer exists', $instances::problemWith(SeatPriceChoice::of(9, 7)));
        $this->assertSame('the plugin behind SeAT price provider \'Old one\' is not installed', $instances::problemWith(SeatPriceChoice::of(4, null)));
        $this->assertSame('no SeAT price provider is picked in Settings', $instances::problemWith(null));

        $this->assertSame('SeAT (Tenerifis Sell + Tenerifis Buy)', $instances::label(SeatPriceChoice::of(9, 8)));
        $this->assertSame('SeAT (Tenerifis Sell)', $instances::label(SeatPriceChoice::of(9, null)));
        $this->assertSame('SeAT (Tenerifis Sell + #7)', $instances::label(SeatPriceChoice::of(9, 7)));
        $this->assertSame([4, 8, 9], array_keys($instances::all()));
    }

    public function test_without_seat_prices_there_is_nothing_to_pick(): void
    {
        $this->assertFalse(SeatPriceInstances::installed());
        $this->assertSame([], SeatPriceInstances::all());
        $this->assertSame('seat-prices is not installed', SeatPriceInstances::problemWith(SeatPriceChoice::of(9, 8)));
    }

    public function test_seat_never_stands_in_for_another_provider(): void
    {
        $this->assertNotContains('seat', PricingService::FALLBACK_PROVIDERS);
    }
}
