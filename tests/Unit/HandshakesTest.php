<?php

namespace ManagerCore\Tests\Unit;

use Carbon\Carbon;
use ManagerCore\Services\Ecosystem\Handshakes;
use ManagerCore\Services\Ecosystem\PluginManifest;
use ManagerCore\Services\PluginBridge;
use ManagerCore\Tests\ArrayCache;
use PHPUnit\Framework\TestCase;

/**
 * How an announcement becomes a row, and how often. Every process boots
 * every plugin, so the throttle is what keeps this from being a write per
 * plugin per page load.
 */
class HandshakesTest extends TestCase
{
    protected function setUp(): void
    {
        ArrayCache::$items = [];
        Carbon::setTestNow();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
    }

    /**
     * A recorder whose Composer, manifests and bridge are what the test says,
     * and which keeps its writes instead of sending them to a table.
     */
    private static function recorder(array $installed, array $capabilities): object
    {
        $manifests = new class($installed) extends PluginManifest {
            public function __construct(private array $installed)
            {
            }

            public function installedPlugins(): array
            {
                return $this->installed;
            }

            public function installedVersion(string $package): ?string
            {
                return $this->installed[$package] ?? null;
            }

            public function pluginKey(string $package): ?string
            {
                return substr($package, strpos($package, '/') + 1);
            }

            public function coreRequirement(string $package): array
            {
                return ['relation' => 'optional', 'minimum' => '1.1.0'];
            }
        };

        $bridge = new class($capabilities) extends PluginBridge {
            public function __construct(private array $names)
            {
            }

            public function registeredCapabilityNames(?string $pluginName = null): array
            {
                return $pluginName === null ? $this->names : array_intersect_key($this->names, [$pluginName => true]);
            }
        };

        return new class($manifests, $bridge) extends Handshakes {
            public array $written = [];

            public function __construct(PluginManifest $manifests, private PluginBridge $fakeBridge)
            {
                parent::__construct($manifests);
            }

            protected function bridge(): PluginBridge
            {
                return $this->fakeBridge;
            }

            protected function upsert(array $rows, string $context, string $source, Carbon $at): void
            {
                foreach ($rows as $row) {
                    $this->written[] = $row + ['context' => $context, 'source' => $source];
                }
            }
        };
    }

    public function test_an_announcement_records_what_composer_the_manifest_and_the_bridge_say(): void
    {
        $recorder = self::recorder(
            ['mattfalahe/structure-manager' => '2.1.0'],
            ['structure-manager' => ['fuel.estimate', 'compliance.getForCorporation']]
        );

        $recorder->announce('structure-manager');

        $this->assertCount(1, $recorder->written);
        $row = $recorder->written[0];
        $this->assertSame('mattfalahe/structure-manager', $row['package']);
        $this->assertSame('2.1.0', $row['package_version']);
        $this->assertSame('2.1.0', $row['plugin_version']);
        $this->assertSame('1.1.0', $row['requires_core']);
        $this->assertSame(['compliance.getForCorporation', 'fuel.estimate'], $row['capabilities']);
        $this->assertSame('plugin', $row['source']);
        $this->assertSame('console', $row['context'], 'outside a web request or a worker');
    }

    public function test_what_the_plugin_says_beats_what_manager_core_works_out(): void
    {
        $recorder = self::recorder(['mattfalahe/structure-manager' => 'dev-dev-5.0'], []);

        $recorder->announce('structure-manager', ['version' => '2.1.0', 'requires_core' => '1.3.0', 'package' => 'not/accepted']);

        $row = $recorder->written[0];
        $this->assertSame('2.1.0', $row['plugin_version']);
        $this->assertSame('dev-dev-5.0', $row['package_version'], 'kept apart, so a rollback is told from a silence');
        $this->assertSame('1.3.0', $row['requires_core']);
        $this->assertSame('mattfalahe/structure-manager', $row['package']);
    }

    public function test_the_same_report_is_written_once_per_interval(): void
    {
        $recorder = self::recorder(['mattfalahe/structure-manager' => '2.1.0'], ['structure-manager' => ['fuel.estimate']]);

        $recorder->announce('structure-manager');
        $recorder->announce('structure-manager');
        $this->assertCount(1, $recorder->written, 'the next page load, same report');
    }

    public function test_a_changed_report_is_written_at_once(): void
    {
        $recorder = self::recorder(['mattfalahe/structure-manager' => '2.1.0'], ['structure-manager' => ['fuel.estimate']]);

        $recorder->announce('structure-manager');
        $recorder->announce('structure-manager', ['version' => '2.1.1']);

        $this->assertCount(2, $recorder->written);
        $this->assertSame('2.1.1', $recorder->written[1]['plugin_version']);
    }

    public function test_a_key_that_is_not_a_plain_slug_is_refused(): void
    {
        $recorder = self::recorder([], []);

        $recorder->announce('<script>');
        $recorder->announce('');
        $recorder->announce(str_repeat('a', 101));

        $this->assertSame([], $recorder->written);
    }

    public function test_a_plugin_manager_core_cannot_place_is_still_recorded_without_a_package(): void
    {
        $recorder = self::recorder([], ['someone-elses-plugin' => ['thing.get']]);

        $recorder->announce('someone-elses-plugin');

        $this->assertNull($recorder->written[0]['package']);
        $this->assertNull($recorder->written[0]['plugin_version']);
        $this->assertSame(['thing.get'], $recorder->written[0]['capabilities']);
    }

    public function test_the_process_knows_who_announced_itself_here(): void
    {
        $recorder = self::recorder(['mattfalahe/structure-manager' => '2.1.0'], []);

        $this->assertSame([], $recorder->announcedInThisProcess());

        $recorder->announce('structure-manager');
        $recorder->announce('ratting-manager');
        $recorder->announce('structure-manager');
        $recorder->announce('<script>');

        $this->assertSame(['ratting-manager', 'structure-manager'], $recorder->announcedInThisProcess());
    }

    public function test_the_worker_view_is_recorded_only_inside_a_worker(): void
    {
        $recorder = self::recorder(['mattfalahe/structure-manager' => '2.1.0'], ['structure-manager' => ['fuel.estimate']]);

        $recorder->observeWorker();

        $this->assertSame([], $recorder->written);
    }
}
