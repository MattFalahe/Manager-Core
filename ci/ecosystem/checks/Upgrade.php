<?php

declare(strict_types=1);

namespace Ecosystem\Checks;

use Ecosystem\Plugin;
use Ecosystem\Report;

/**
 * Runs on an install of the plugin's last release just updated to the commit
 * under test, beside a fresh install of that commit in another database. Both
 * must end with the same tables, columns and indexes, and the update must not
 * leave a schedule a fresh install does not have. A guard that skips a change
 * on an install that already has the table, or a schedule nothing removes,
 * shows only on the servers that update.
 */
final class UpgradeCheck
{
    public function run(Plugin $p, Report $r, array $o): void
    {
        $fresh = (string) ($o['fresh'] ?? '');
        if (!preg_match('/^\w+$/', $fresh)) {
            $r->error('upgrade', null, null, 'Pass --fresh=<database holding a fresh install>.');

            return;
        }
        if (!$p->lastTag) {
            $r->notice('upgrade', null, null, 'No release yet, so there is nothing to update from.');

            return;
        }
        if (!Seat::boot($o, $r, 'upgrade')) {
            return;
        }
        $db = \Illuminate\Support\Facades\DB::connection();
        $from = "An install of {$p->lastTag} updated to this commit";
        $updated = Seat::schema($db, $db->getDatabaseName());
        $new = Seat::schema($db, $fresh);
        $freshTables = [];
        foreach (array_keys($new) as $what) {
            $freshTables[self::table($what)] = true;
        }

        foreach ($new as $what => $definition) {
            if (!isset($updated[$what])) {
                $r->error('upgrade', null, null, "$from has no $what, which a fresh install has ($definition).");
            } elseif ($updated[$what] !== $definition) {
                $r->error('upgrade', null, null, "$from has $what as {$updated[$what]}, a fresh install as $definition.");
            }
        }
        foreach (array_diff_key($updated, $new) as $what => $definition) {
            $table = self::table($what);
            if (!isset($freshTables[$table]) && preg_match('/^' . SdeCheck::NAME . '$/', $table)) {
                // The SDE, loaded on this install only.
                continue;
            }
            $r->error('upgrade', null, null, "$from keeps $what, which a fresh install does not have.");
        }
        $r->covered('upgrade', "schema of an install updated from {$p->lastTag}, against a fresh install, " . count($freshTables) . ' tables');

        $this->schedules($p, $r, $db, $fresh, $from);
    }

    private function schedules(Plugin $p, Report $r, $db, string $fresh, string $from): void
    {
        $commands = [];
        foreach (\Illuminate\Support\Facades\Artisan::all() as $name => $command) {
            $class = get_class($command);
            if (array_filter(array_keys($p->psr4), fn ($prefix) => str_starts_with($class, $prefix))) {
                $commands[$name] = true;
            }
        }
        $prefixes = [];
        foreach (array_keys($commands) as $name) {
            if (str_contains($name, ':')) {
                $prefixes[strtok($name, ':') . ':'] = true;
            }
        }
        $freshRows = $db->table($fresh . '.schedules')->pluck('command')->all();
        $checked = 0;
        foreach ($db->table('schedules')->pluck('command') as $command) {
            $name = (string) strtok((string) $command, ' ');
            if (!array_filter(array_keys($prefixes), fn ($prefix) => str_starts_with($name, $prefix))) {
                continue;
            }
            $checked++;
            if (!isset($commands[$name])) {
                $r->error('upgrade-schedule', null, null, "$from still schedules '$command', a command this commit no longer has, so it fails every time it is due. List it in the seeder's deprecated schedules.");
            } elseif (!in_array($command, $freshRows, true)) {
                $r->error('upgrade-schedule', null, null, "$from still schedules '$command', which a fresh install does not: an earlier release seeded it and nothing takes it out.");
            }
        }
        $r->covered('upgrade-schedule', "$checked of the plugin's schedules after the update");
    }

    private static function table(string $what): string
    {
        return preg_match('/^(?:column|index) ([^.]+)\./', $what, $m) ? $m[1] : '';
    }
}
