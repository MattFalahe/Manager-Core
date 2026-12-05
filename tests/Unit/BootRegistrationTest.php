<?php

namespace ManagerCore\Tests\Unit;

use ManagerCore\Helpers\LogWhenChanged;
use ManagerCore\Models\EventSubscription;
use ManagerCore\Services\ESI\EsiNotificationRegistry;
use ManagerCore\Services\EventBus;
use ManagerCore\Services\PluginBridge;
use ManagerCore\Services\PricingService;
use ManagerCore\Tests\ArrayCache;
use ManagerCore\Tests\ArrayLog;
use PHPUnit\Framework\TestCase;

/**
 * What plugins register from their boot, which SeAT runs on every process
 * start, dozens a minute. With nothing new, that should cost one read per
 * plugin and log nothing. The rows are dev's, as Structure Manager and HR
 * Manager left them on 5 Dec 2026.
 */
class BootRegistrationTest extends TestCase
{
    /** Fuel blocks, strontium, the six charters and magmatic gas. */
    const STRUCTURE_TYPES = [4051, 4246, 4247, 4312, 16275, 24592, 24593, 24594, 24595, 24596, 24597, 81143];

    const HR_SUBSCRIPTIONS = [
        'mining.*' => 'hr.onMiningEvent',
        'member.contribution.stalled' => 'hr.onWalletStalled',
        'member.contribution.milestone' => 'hr.onWalletMilestone',
        'member.tax.compliance_dropped' => 'hr.onWalletComplianceDropped',
        'member.contribution.drop_detected' => 'hr.onContributionDropDetected',
        'wallet.unusual_recipient_detected' => 'hr.onUnusualRecipient',
        'pings.broadcast.sent' => 'hr.onBroadcastSent',
        'pings.formup.scheduled' => 'hr.onFormupScheduled',
        'blueprint.request.*' => 'hr.onBlueprintRequest',
        'structure.alert.*' => 'hr.onStructureAlert',
        'buyback.offer.published' => 'hr.onBuybackOffer',
        'buyback.contract.completed' => 'hr.onBuybackCompleted',
        'ratting.gone_quiet' => 'hr.onRattingGoneQuiet',
        'ratting.departed' => 'hr.onRattingDeparted',
    ];

    protected function setUp(): void
    {
        ArrayCache::$items = [];
        ArrayLog::$lines = [];
    }

    private static function structureRows(int $priority = 1): array
    {
        $rows = [];
        foreach (['insmother-c-j6mt', 'jita'] as $market) {
            foreach (self::STRUCTURE_TYPES as $typeId) {
                $rows[] = ['plugin_name' => 'structure-manager', 'type_id' => $typeId, 'market' => $market, 'priority' => $priority];
            }
        }

        return $rows;
    }

    /** Pricing over an array of subscription rows, counting its reads and writes. */
    private static function pricing(array $rows): PricingService
    {
        return new class ($rows) extends PricingService {
            public array $rows;
            public int $reads = 0;
            public array $readIds = [];
            public array $saves = [];
            public array $fetched = [];
            public array $unpriced = [];
            /** What the insert reports added, when another start got there first. */
            public ?int $added = null;

            public function __construct(array $rows)
            {
                $this->rows = $rows;
            }

            protected function typeSubscriptionRows(string $market, array $typeIds): iterable
            {
                $this->reads++;
                $this->readIds = $typeIds;

                return array_map(fn ($row) => (object) $row, array_filter(
                    $this->rows,
                    fn ($row) => $row['market'] === $market && in_array($row['type_id'], $typeIds, true)
                ));
            }

            protected function saveTypeSubscriptions(string $pluginName, string $market, array $missing, array $moved, int $priority): array
            {
                $this->saves[] = ['missing' => $missing, 'moved' => $moved, 'priority' => $priority];

                return [$this->added ?? count($missing), count($moved)];
            }

            protected function typeIdsWithoutPrice(string $market, array $typeIds): array
            {
                return array_values(array_intersect($typeIds, $this->unpriced));
            }

            protected function queueFirstFetch(string $market, array $typeIds): void
            {
                $this->fetched[] = [$market, $typeIds];
            }
        };
    }

    public function test_types_already_held_cost_one_read_and_log_nothing(): void
    {
        $pricing = self::pricing(self::structureRows());

        $pricing->registerTypes('structure-manager', self::STRUCTURE_TYPES, 'insmother-c-j6mt', 1, false);

        $this->assertSame(1, $pricing->reads);
        $this->assertSame([], $pricing->saves);
        $this->assertSame([], ArrayLog::$lines);
    }

    public function test_only_the_missing_types_are_added_and_the_line_says_so(): void
    {
        $rows = array_values(array_filter(self::structureRows(), fn ($row) => !in_array($row['type_id'], [24596, 24597], true)));
        $pricing = self::pricing($rows);

        $pricing->registerTypes('structure-manager', self::STRUCTURE_TYPES, 'jita', 1, false);

        $this->assertSame([['missing' => [24596, 24597], 'moved' => [], 'priority' => 1]], $pricing->saves);
        $this->assertSame([['info', "[Manager Core] Plugin 'structure-manager' registered 12 type IDs for market 'jita' (2 new)"]], ArrayLog::$lines);
    }

    public function test_a_new_priority_moves_what_the_plugin_holds(): void
    {
        $pricing = self::pricing(self::structureRows(1));

        $pricing->registerTypes('structure-manager', [4051, 4246], 'jita', 5, false);

        $this->assertSame([['missing' => [], 'moved' => [4051, 4246], 'priority' => 5]], $pricing->saves);
        $this->assertStringEndsWith('(0 new, 2 at a new priority)', ArrayLog::$lines[0][1]);
    }

    /** Another plugin's rows are not this one's, but they do mean the market already fetches the type. */
    public function test_another_plugins_rows_count_for_the_first_fetch_only(): void
    {
        $pricing = self::pricing(self::structureRows());
        $pricing->unpriced = [4051];

        $pricing->registerTypes('buyback-manager', [4051, 4246, 34], 'jita');

        $this->assertSame([4051, 4246, 34], $pricing->saves[0]['missing']);
        // 34 had no subscriber at Jita, and 4051 none of its price yet.
        $this->assertSame([['jita', [34, 4051]]], $pricing->fetched);
    }

    /** The table compares names without case, so this is the same plugin's row. */
    public function test_a_plugin_name_in_another_case_holds_the_same_rows(): void
    {
        $pricing = self::pricing(self::structureRows());

        $pricing->registerTypes('Structure-Manager', self::STRUCTURE_TYPES, 'jita', 1, false);

        $this->assertSame([], $pricing->saves);
    }

    public function test_rows_another_start_added_first_are_not_logged(): void
    {
        $pricing = self::pricing([]);
        $pricing->added = 0;

        $pricing->registerTypes('structure-manager', [4051], 'jita', 1, false);

        $this->assertCount(1, $pricing->saves);
        $this->assertSame([], ArrayLog::$lines);
    }

    public function test_ids_arrive_as_numbers_once_each_and_none_reads_nothing(): void
    {
        $pricing = self::pricing(self::structureRows());

        $pricing->registerTypes('structure-manager', ['4051', 4051, '4246'], 'jita', 1, false);
        $this->assertSame([4051, 4246], $pricing->readIds);

        $pricing->registerTypes('structure-manager', [], 'jita', 1, false);
        $this->assertSame(1, $pricing->reads);
    }

    /** An event bus over HR Manager's stored subscriptions, counting its reads. */
    private static function bus(bool $booting = true, array $stored = self::HR_SUBSCRIPTIONS): EventBus
    {
        $rows = [];
        foreach ($stored as $pattern => $capability) {
            $rows[] = new EventSubscription([
                'subscriber_plugin' => 'hr-manager',
                'event_pattern' => $pattern,
                'handler_capability' => $capability,
                'is_queued' => false,
                'queue_name' => null,
                'priority' => 0,
                'is_active' => true,
            ]);
        }

        return new class ($rows, $booting) extends EventBus {
            public array $rows;
            public bool $isBooting;
            public int $pluginReads = 0;
            public int $rowReads = 0;

            public function __construct(array $rows, bool $booting)
            {
                parent::__construct(new PluginBridge());
                $this->rows = $rows;
                $this->isBooting = $booting;
            }

            protected function booting(): bool
            {
                return $this->isBooting;
            }

            protected function subscriptionsOf(string $subscriberPlugin): iterable
            {
                $this->pluginReads++;

                return array_filter($this->rows, fn ($row) => $row->subscriber_plugin === $subscriberPlugin);
            }

            /** As the table answers: without regard to case. */
            protected function subscriptionRow(string $subscriberPlugin, string $eventPattern, string $handlerCapability): ?EventSubscription
            {
                $this->rowReads++;
                foreach ($this->rows as $row) {
                    if (strcasecmp($row->subscriber_plugin, $subscriberPlugin) === 0
                        && strcasecmp($row->event_pattern, $eventPattern) === 0
                        && strcasecmp($row->handler_capability, $handlerCapability) === 0) {
                        return $row;
                    }
                }

                return null;
            }
        };
    }

    public function test_a_boot_that_changes_nothing_reads_each_plugin_once(): void
    {
        $bus = self::bus();

        foreach (self::HR_SUBSCRIPTIONS as $pattern => $capability) {
            $this->assertSame($pattern, $bus->subscribe('hr-manager', $pattern, $capability)->event_pattern);
        }

        $this->assertSame(1, $bus->pluginReads);
        $this->assertSame(0, $bus->rowReads);
        $this->assertSame([], ArrayLog::$lines);
    }

    public function test_a_changed_subscription_is_still_updated_during_boot(): void
    {
        $bus = self::bus();

        $row = $bus->subscribe('hr-manager', 'mining.*', 'hr.onMiningEvent', ['queued' => true]);

        $this->assertTrue($row->is_queued);
        $this->assertSame([['info', '[Manager Core] Event subscription updated: hr-manager -> mining.* via hr.onMiningEvent']], ArrayLog::$lines);
    }

    public function test_a_new_subscription_is_asked_for_once_and_created_once(): void
    {
        $bus = self::bus();

        $bus->subscribe('hr-manager', 'industry.job.*', 'hr.onIndustryJob');
        $bus->subscribe('hr-manager', 'industry.job.*', 'hr.onIndustryJob');

        $this->assertSame(1, $bus->rowReads);
        $this->assertSame([['info', '[Manager Core] Event subscription created: hr-manager -> industry.job.* via hr.onIndustryJob']], ArrayLog::$lines);
    }

    /** Creating it again would break the table's unique key. */
    public function test_a_pattern_stored_in_another_case_is_found_not_created(): void
    {
        $bus = self::bus(true, ['Mining.*' => 'hr.onMiningEvent']);

        $bus->subscribe('hr-manager', 'mining.*', 'hr.onMiningEvent');

        $this->assertSame(1, $bus->rowReads);
        $this->assertSame([], ArrayLog::$lines);
    }

    public function test_after_the_boot_each_subscribe_reads_the_table(): void
    {
        $bus = self::bus();
        $bus->subscribe('hr-manager', 'mining.*', 'hr.onMiningEvent');

        $bus->isBooting = false;
        $bus->subscribe('hr-manager', 'mining.*', 'hr.onMiningEvent');
        $bus->subscribe('hr-manager', 'ratting.departed', 'hr.onRattingDeparted');

        $this->assertSame(1, $bus->pluginReads);
        $this->assertSame(2, $bus->rowReads);
    }

    public function test_a_line_is_written_once_until_what_it_says_changes(): void
    {
        $this->assertTrue(LogWhenChanged::write('info', 'capabilities', ['a', 'b'], 'two'));
        $this->assertFalse(LogWhenChanged::write('info', 'capabilities', ['a', 'b'], 'two'));
        $this->assertTrue(LogWhenChanged::write('info', 'bridge_discovered', ['a', 'b'], 'other line'));
        $this->assertTrue(LogWhenChanged::write('info', 'capabilities', ['a', 'b', 'c'], 'three'));

        $this->assertSame([['info', 'two'], ['info', 'other line'], ['info', 'three']], ArrayLog::$lines);
    }

    /** Each start builds the registry anew; the cache is what they share. */
    public function test_each_start_registering_the_same_handler_logs_it_once(): void
    {
        foreach ([1, 2, 3] as $start) {
            (new EsiNotificationRegistry())->register(['StructureUnderAttack', 'StructureLostShields'], 'StructureManager\Handlers\StructureEventHandler', 'structure-manager', ['queued' => true]);
        }
        $this->assertCount(1, ArrayLog::$lines);

        (new EsiNotificationRegistry())->register(['StructureUnderAttack', 'StructureLostShields', 'StructureLostArmor'], 'StructureManager\Handlers\StructureEventHandler', 'structure-manager', ['queued' => true]);
        $this->assertCount(2, ArrayLog::$lines);
        $this->assertStringContainsString('registered 3 type(s)', ArrayLog::$lines[1][1]);
    }
}
