<?php

namespace ManagerCore\Tests\Unit;

use Carbon\Carbon;
use ManagerCore\Services\Watchdog\Checks\BridgeLinkBrokenCheck;
use ManagerCore\Services\Watchdog\Checks\PluginQuietCheck;
use ManagerCore\Tests\ArrayCache;
use PHPUnit\Framework\TestCase;

/**
 * The two Watchdog checks that read the handshakes: what they post, and when
 * they stay quiet. The Watchdog stores an alert's dedup keys once it is
 * delivered; deliver() does the same here.
 */
class EcosystemWatchdogChecksTest extends TestCase
{
    protected function setUp(): void
    {
        ArrayCache::$items = [];
    }

    private static function deliver(?array $alert): void
    {
        foreach ($alert['dedup_keys'] ?? [] as $kv) {
            ArrayCache::$items[$kv['key']] = 'sent';
        }
    }

    private static function quietCheck(): object
    {
        return new class extends PluginQuietCheck {
            public function alert(array $rows): ?array
            {
                return $this->buildAlert($rows);
            }
        };
    }

    private static function linkCheck(): object
    {
        return new class extends BridgeLinkBrokenCheck {
            public function alert(array $findings): ?array
            {
                return $this->buildAlert($findings);
            }
        };
    }

    private static function row(string $plugin, string $label, string $state): array
    {
        return [
            'plugin' => $plugin,
            'label' => $label,
            'state' => $state,
            'last_heard_at' => Carbon::now()->subHours(3),
            'contexts' => ['console'],
            'package' => 'mattfalahe/' . $plugin,
            'recorded_version' => '2.1.0',
            'installed_version' => $state === 'gone' ? null : '2.1.0',
        ];
    }

    public function test_a_quiet_plugin_is_a_warning_and_repeats_only_after_its_hour(): void
    {
        $check = self::quietCheck();
        $rows = [self::row('structure-manager', 'Structure Manager', 'quiet')];

        $alert = $check->alert($rows);
        $this->assertSame('warning', $alert['severity']);
        $this->assertSame('Structure Manager has gone quiet', $alert['title']);
        $this->assertStringContainsString('Structure Manager 2.1.0 last announced itself 3h ago', $alert['message']);
        $this->assertSame(3600, $alert['dedup_keys'][0]['ttl']);
        self::deliver($alert);

        $this->assertNull($check->alert($rows), 'inside the hour');
    }

    public function test_a_removed_plugin_is_said_once_as_a_notice(): void
    {
        $check = self::quietCheck();
        $rows = [self::row('structure-manager', 'Structure Manager', 'gone')];

        $alert = $check->alert($rows);
        $this->assertSame('info', $alert['severity']);
        $this->assertSame('Structure Manager is no longer installed', $alert['title']);
        $this->assertSame(7 * 86400, $alert['dedup_keys'][0]['ttl']);
        self::deliver($alert);

        $this->assertNull($check->alert($rows));
    }

    public function test_a_replaced_or_unverified_plugin_is_never_posted(): void
    {
        $check = self::quietCheck();

        $this->assertNull($check->alert([
            self::row('structure-manager', 'Structure Manager', 'replaced'),
            self::row('someone-elses-plugin', 'Someone Elses Plugin', 'unverified'),
        ]));
    }

    public function test_a_new_quiet_plugin_is_posted_while_an_old_one_waits(): void
    {
        $check = self::quietCheck();
        self::deliver($check->alert([self::row('structure-manager', 'Structure Manager', 'quiet')]));

        $alert = $check->alert([
            self::row('structure-manager', 'Structure Manager', 'quiet'),
            self::row('hr-manager', 'HR Manager', 'quiet'),
        ]);

        $this->assertSame('HR Manager has gone quiet', $alert['title']);
        $this->assertStringNotContainsString('Structure Manager', $alert['message']);
    }

    private static function finding(string $kind, string $plugin, string $text): array
    {
        return ['kind' => $kind, 'plugin' => $plugin, 'capability' => null, 'key' => "{$kind}:{$plugin}:" . md5($text), 'text' => $text];
    }

    public function test_a_broken_link_names_the_fix_for_its_kind_and_waits_a_day(): void
    {
        $check = self::linkCheck();
        $findings = [self::finding('worker_missing', 'corp-wallet-manager', "The queue worker has not got Corp Wallet Manager's wallet.getCorpSummary.")];

        $alert = $check->alert($findings);
        $this->assertSame('A Plugin Bridge link is broken', $alert['title']);
        $this->assertStringContainsString('Restart the queue worker', $alert['message']);
        $this->assertStringNotContainsString('Update Manager Core', $alert['message']);
        $this->assertSame(86400, $alert['dedup_keys'][0]['ttl']);
        self::deliver($alert);

        $this->assertNull($check->alert($findings));

        $alert = $check->alert(array_merge($findings, [self::finding('core_call_unserved', 'buyback-manager', "Buyback Manager calls Manager Core's pricing.getVariantPrices.")]));
        $this->assertSame(1, $alert['context']['broken_links'], 'only the new link');
        $this->assertStringContainsString('Update Manager Core.', $alert['message']);
    }

    public function test_a_long_list_is_cut_and_counted(): void
    {
        $findings = [];
        for ($i = 1; $i <= 11; $i++) {
            $findings[] = self::finding('call_unserved', 'hr-manager', "HR Manager calls thing.{$i} on Corp Wallet Manager, which does not provide it.");
        }

        $alert = self::linkCheck()->alert($findings);

        $this->assertStringContainsString('• and 3 more.', $alert['message']);
        $this->assertSame(11, $alert['context']['broken_links']);
        $this->assertCount(11, $alert['dedup_keys'], 'every link is remembered, listed or not');
    }
}
