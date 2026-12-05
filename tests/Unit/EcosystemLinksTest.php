<?php

namespace ManagerCore\Tests\Unit;

use Carbon\Carbon;
use ManagerCore\Services\Ecosystem\EcosystemHealth;
use PHPUnit\Framework\TestCase;

/**
 * What counts as a broken link between installed plugins, and which
 * announced plugins count as quiet. The manifests here are cut down from the
 * real ones the plugins ship.
 */
class EcosystemLinksTest extends TestCase
{
    private const CWM_PROVIDES = ['wallet.getCorpSummary', 'wallet.getCorpOutflows', 'contribution.getCharacterTrend'];

    private static function plugin(string $label, ?string $version, ?array $manifest): array
    {
        return ['package' => 'mattfalahe/' . strtolower(str_replace(' ', '-', $label)), 'version' => $version, 'label' => $label, 'manifest' => $manifest];
    }

    /** HR Manager calling Corp Wallet Manager and Blueprint Manager, as their manifests say. */
    private static function suite(): array
    {
        return [
            'hr-manager' => self::plugin('HR Manager', '1.0.1', [
                'plugin' => 'hr-manager',
                'capabilities' => [
                    'provides' => ['hr.getAssessment'],
                    'calls' => [
                        'corp-wallet-manager:wallet.getCorpSummary',
                        'corp-wallet-manager:contribution.getCharacterTrend',
                        'blueprint-manager:blueprint.getCorpSummary',
                    ],
                ],
            ]),
            'corp-wallet-manager' => self::plugin('Corp Wallet Manager', '3.0.2', [
                'plugin' => 'corp-wallet-manager',
                'capabilities' => ['provides' => self::CWM_PROVIDES],
            ]),
        ];
    }

    private static function live(): array
    {
        return [
            'ManagerCore' => ['pricing.getPrices', 'pricing.subscribeTypes'],
            'hr-manager' => ['hr.getAssessment'],
            'corp-wallet-manager' => self::CWM_PROVIDES,
        ];
    }

    private static function kinds(array $findings): array
    {
        return array_column($findings, 'kind');
    }

    public function test_an_install_where_everything_answers_has_no_findings(): void
    {
        $this->assertSame([], EcosystemHealth::linkFindings(self::suite(), self::live(), [], [], '1.2.0'));
    }

    public function test_a_call_to_a_plugin_that_is_not_installed_is_not_a_fault(): void
    {
        // blueprint-manager is called by HR Manager and not installed here.
        $findings = EcosystemHealth::linkFindings(self::suite(), self::live(), [], [], '1.2.0');

        $this->assertNotContains('call_unserved', self::kinds($findings));
    }

    public function test_a_capability_the_manifest_promises_and_the_plugin_did_not_register(): void
    {
        $live = self::live();
        $live['corp-wallet-manager'] = ['wallet.getCorpOutflows', 'contribution.getCharacterTrend'];

        $findings = EcosystemHealth::linkFindings(self::suite(), $live, [], [], '1.2.0');

        $this->assertSame(['declared_missing'], self::kinds($findings), 'the call to it folds into the same line');
        $this->assertStringContainsString('Corp Wallet Manager 3.0.2 did not register wallet.getCorpSummary', $findings[0]['text']);
        $this->assertStringContainsString('Called by HR Manager.', $findings[0]['text']);
    }

    public function test_a_plugin_that_registered_nothing_is_one_line_not_one_per_capability(): void
    {
        $live = self::live();
        unset($live['corp-wallet-manager']);

        $findings = EcosystemHealth::linkFindings(self::suite(), $live, [], [], '1.2.0');

        $this->assertSame(['none_registered'], self::kinds($findings));
        $this->assertStringContainsString('none of the 3 capabilities', $findings[0]['text']);
        $this->assertStringEndsWith('Called by HR Manager.', $findings[0]['text'], 'two calls, one caller named once');
    }

    public function test_a_call_the_installed_plugin_does_not_provide_names_both_sides(): void
    {
        $installed = self::suite();
        // An older Blueprint Manager, from before it provided getCorpSummary.
        $installed['blueprint-manager'] = self::plugin('Blueprint Manager', '1.9.0', [
            'plugin' => 'blueprint-manager',
            'capabilities' => ['provides' => ['blueprint.getCharacterStats']],
        ]);
        $live = self::live() + ['blueprint-manager' => ['blueprint.getCharacterStats']];

        $findings = EcosystemHealth::linkFindings($installed, $live, [], [], '1.2.0');

        $this->assertSame(['call_unserved'], self::kinds($findings));
        $this->assertSame(
            'HR Manager 1.0.1 calls blueprint.getCorpSummary on Blueprint Manager 1.9.0, which does not provide it.',
            $findings[0]['text']
        );
    }

    public function test_a_call_into_manager_core_that_this_manager_core_lacks(): void
    {
        $installed = ['buyback-manager' => self::plugin('Buyback Manager', '1.0.0', [
            'plugin' => 'buyback-manager',
            'capabilities' => ['calls' => ['ManagerCore:pricing.getPrices', 'ManagerCore:pricing.getVariantPrices']],
        ])];

        $findings = EcosystemHealth::linkFindings($installed, self::live(), [], [], '1.1.0');

        $this->assertSame(['core_call_unserved'], self::kinds($findings));
        $this->assertStringContainsString("calls Manager Core's pricing.getVariantPrices, which Manager Core 1.1.0 does not provide", $findings[0]['text']);
    }

    public function test_a_call_to_whichever_plugin_provides_it_is_left_to_the_build_checks(): void
    {
        $installed = ['ratting-manager' => self::plugin('Ratting Manager', '1.0.0', [
            'plugin' => 'ratting-manager',
            'capabilities' => ['calls' => ['*:notify']],
        ])];

        $this->assertSame([], EcosystemHealth::linkFindings($installed, self::live(), [], [], '1.2.0'));
    }

    public function test_what_a_plugin_provides_only_beside_another_is_expected_only_when_that_one_is_installed(): void
    {
        $mining = self::plugin('Mining Manager', '3.0.0', [
            'plugin' => 'mining-manager',
            'capabilities' => ['provides' => ['mining.getCharacterTaxStatus']],
            'when_installed' => ['structure-manager' => ['provides' => ['mining.metenox.cargoSnapshot', 'structure.notify_alert']]],
        ]);
        $live = ['mining-manager' => ['mining.getCharacterTaxStatus']];

        $this->assertSame([], EcosystemHealth::linkFindings(['mining-manager' => $mining], $live, [], [], '1.2.0'));

        $withStructure = [
            'mining-manager' => $mining,
            'structure-manager' => self::plugin('Structure Manager', '2.0.5', ['plugin' => 'structure-manager']),
        ];
        $findings = EcosystemHealth::linkFindings($withStructure, $live, [], [], '1.2.0');

        $this->assertSame(['declared_missing', 'declared_missing'], self::kinds($findings));
        $this->assertSame(['mining.metenox.cargoSnapshot', 'structure.notify_alert'], array_column($findings, 'capability'));
    }

    public function test_a_plugin_without_a_manifest_that_stopped_registering_anything(): void
    {
        $installed = ['someone-elses-plugin' => self::plugin('Someone Elses Plugin', '0.4.0', null)];
        $stored = ['someone-elses-plugin' => ['thing.get', 'thing.list']];

        $findings = EcosystemHealth::linkFindings($installed, [], $stored, [], '1.2.0');
        $this->assertSame(['stored_gone'], self::kinds($findings));
        $this->assertStringContainsString('registered 2 capabilities before and none now', $findings[0]['text']);

        $this->assertSame([], EcosystemHealth::linkFindings($installed, ['someone-elses-plugin' => ['thing.get']], $stored, [], '1.2.0'),
            'still registering something: what it dropped is its own business, and the registry prunes it');
    }

    public function test_the_queue_worker_missing_what_the_rest_of_seat_has(): void
    {
        $worker = ['corp-wallet-manager' => [
            'capabilities' => ['contribution.getCharacterTrend', 'wallet.getCorpOutflows'],
            'version' => '3.0.1',
            'seen_at' => Carbon::now(),
        ]];

        $findings = EcosystemHealth::linkFindings(self::suite(), self::live(), [], $worker, '1.2.0');

        $this->assertSame(['worker_missing'], self::kinds($findings));
        $this->assertSame(
            "The queue worker has not got Corp Wallet Manager's wallet.getCorpSummary. It still runs Corp Wallet Manager 3.0.1; 3.0.2 is installed.",
            $findings[0]['text']
        );
    }

    public function test_an_old_worker_that_has_everything_is_not_a_broken_link(): void
    {
        $worker = ['corp-wallet-manager' => ['capabilities' => self::CWM_PROVIDES, 'version' => '3.0.1', 'seen_at' => Carbon::now()]];

        $this->assertSame([], EcosystemHealth::linkFindings(self::suite(), self::live(), [], $worker, '1.2.0'));
    }

    public function test_each_finding_has_a_key_that_changes_with_what_is_broken(): void
    {
        $live = self::live();
        $live['corp-wallet-manager'] = ['contribution.getCharacterTrend'];

        $keys = array_column(EcosystemHealth::linkFindings(self::suite(), $live, [], [], '1.2.0'), 'key');

        $this->assertCount(2, array_unique($keys));
    }

    // Who is held to the rules

    public function test_a_release_that_does_not_announce_itself_is_never_reported(): void
    {
        $installed = self::suite() + ['someone-elses-plugin' => self::plugin('Someone Elses Plugin', '0.4.0', null)];
        $live = self::live();
        $live['corp-wallet-manager'] = ['contribution.getCharacterTrend', 'wallet.getCorpOutflows'];
        $stored = ['someone-elses-plugin' => ['thing.get']];
        $worker = ['hr-manager' => ['capabilities' => [], 'version' => '1.0.0', 'seen_at' => Carbon::now()]];

        $this->assertNotSame([], EcosystemHealth::linkFindings($installed, $live, $stored, $worker, '1.2.0'), 'all of it is broken');
        $this->assertSame([], EcosystemHealth::linkFindings($installed, $live, $stored, $worker, '1.2.0', []));
    }

    public function test_an_announcing_caller_still_hears_about_a_silent_plugin_it_calls(): void
    {
        $live = self::live();
        $live['corp-wallet-manager'] = ['contribution.getCharacterTrend', 'wallet.getCorpOutflows'];
        $worker = ['corp-wallet-manager' => ['capabilities' => [], 'version' => '3.0.1', 'seen_at' => Carbon::now()]];

        $findings = EcosystemHealth::linkFindings(self::suite(), $live, [], $worker, '1.2.0', ['hr-manager']);

        $this->assertSame(['call_unserved'], self::kinds($findings), 'nothing said against Corp Wallet Manager itself, worker included');
        $this->assertSame(
            'HR Manager 1.0.1 calls wallet.getCorpSummary on Corp Wallet Manager 3.0.2, which does not provide it.',
            $findings[0]['text']
        );
    }

    public function test_an_announcing_plugin_is_held_to_its_own_manifest_and_its_worker(): void
    {
        $live = self::live();
        $live['corp-wallet-manager'] = ['contribution.getCharacterTrend', 'wallet.getCorpOutflows'];
        $worker = ['corp-wallet-manager' => ['capabilities' => ['contribution.getCharacterTrend'], 'version' => '3.0.1', 'seen_at' => Carbon::now()]];

        $findings = EcosystemHealth::linkFindings(self::suite(), $live, [], $worker, '1.2.0', ['corp-wallet-manager']);

        $this->assertSame(['declared_missing', 'worker_missing'], self::kinds($findings));
        $this->assertStringNotContainsString('Called by', $findings[0]['text'], 'HR Manager does not announce itself, so it is not named');
    }

    // Quiet

    private static function announced(string $ago, ?string $package = 'mattfalahe/structure-manager', ?string $version = '2.1.0'): array
    {
        return ['structure-manager' => [
            'last_heard_at' => Carbon::parse('2026-12-01 12:00:00')->sub($ago),
            'contexts' => ['console', 'web'],
            'package' => $package,
            'package_version' => $version,
            'plugin_version' => $version,
        ]];
    }

    private static function classify(array $announced, array $installed): array
    {
        return EcosystemHealth::classifyQuiet(
            $announced,
            $installed,
            ['structure-manager' => 'Structure Manager'],
            Carbon::parse('2026-12-01 12:00:00'),
            EcosystemHealth::QUIET_AFTER_SECONDS
        );
    }

    public function test_a_plugin_heard_from_inside_the_window_is_not_quiet(): void
    {
        $this->assertSame([], self::classify(self::announced('1 hour 59 minutes'), ['mattfalahe/structure-manager' => '2.1.0']));
    }

    public function test_the_same_build_silent_past_the_window_is_quiet(): void
    {
        $rows = self::classify(self::announced('3 hours'), ['mattfalahe/structure-manager' => '2.1.0']);

        $this->assertSame('quiet', $rows[0]['state']);
        $this->assertSame('2.1.0', $rows[0]['recorded_version']);
    }

    public function test_a_package_no_longer_installed_is_gone(): void
    {
        $this->assertSame('gone', self::classify(self::announced('3 hours'), ['mattfalahe/structure-manager' => null])[0]['state']);
    }

    public function test_a_different_build_in_its_place_is_replaced_not_quiet(): void
    {
        // Rolled back to a version from before the handshake: silent, and not a fault.
        $this->assertSame('replaced', self::classify(self::announced('3 hours'), ['mattfalahe/structure-manager' => '2.0.5'])[0]['state']);
    }

    public function test_a_plugin_whose_package_was_never_known_is_not_guessed_at(): void
    {
        $this->assertSame('unverified', self::classify(self::announced('3 hours', null), [])[0]['state']);
    }
}
