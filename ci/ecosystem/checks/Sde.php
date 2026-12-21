<?php

declare(strict_types=1);

namespace Ecosystem\Checks;

use Ecosystem\Plugin;
use Ecosystem\Report;
use Ecosystem\Source;

/**
 * Runs once eve:update:sde has loaded the SDE. Every SDE table the plugin's
 * code reads is one SeAT installs, or one the plugin registers and that then
 * arrives; every table.column it names is a column that table has; every
 * SeAT SDE model it uses exists. A typo or a table SeAT dropped otherwise
 * shows only as a query exception on an operator's install.
 */
final class SdeCheck
{
    /** SDE table names: a lower-case group, then camel case, as CCP and Fuzzwork name them. */
    public const NAME = '(?:inv|map|dgm|ram|sta|chr|crp|agt|cert|eve|industry|planet|trn|skin|war|translation)[A-Z]\w*';

    private const SQL_WORDS = ['where', 'on', 'join', 'left', 'right', 'inner', 'outer', 'cross', 'group', 'order', 'limit',
        'set', 'using', 'and', 'or', 'union', 'having', 'straight_join', 'natural', 'as', 'force', 'use', 'ignore', 'for', 'into'];

    public function run(Plugin $p, Report $r, array $o): void
    {
        if (!Seat::boot($o, $r, 'sde')) {
            return;
        }
        $db = \Illuminate\Support\Facades\DB::connection();
        $columns = [];
        foreach ($db->select('SELECT TABLE_NAME t, COLUMN_NAME c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ?', [$db->getDatabaseName()]) as $row) {
            $columns[$row->t][strtolower($row->c)] = true;
        }
        $own = array_flip(Seat::pluginTables($p));
        $registered = array_flip((array) config('seat.sde.tables', []));

        $tables = [];
        $dotted = [];
        $guarded = [];
        $models = [];
        foreach ($p->filesMatching('~^(src|resources)/.*\.php$~') as $file) {
            $text = $p->read($file);
            $code = Source::withoutComments($file, $text);
            // alias => every table it stands for in this file; one that means two tables is dropped.
            $aliasOf = [];

            preg_match_all('/(?:DB::table|->table|->from|->join|->leftJoin|->rightJoin|->crossJoin|->joinWhere|->leftJoinWhere)\(\s*([\'"])(\w+)(?:\s+as\s+(\w+))?\1/i', $code, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            foreach ($m as $hit) {
                if (preg_match('/^' . self::NAME . '$/', $hit[2][0])) {
                    $tables[$hit[2][0]][] = [$file, Source::lineOf($code, $hit[0][1])];
                }
                if (!empty($hit[3][0])) {
                    $aliasOf[$hit[3][0]][$hit[2][0]] = true;
                }
            }
            preg_match_all('/\$table\s*=\s*([\'"])(' . self::NAME . ')\1/', $code, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            foreach ($m as $hit) {
                $tables[$hit[2][0]][] = [$file, Source::lineOf($code, $hit[0][1])];
            }
            preg_match_all('/hasTable\(\s*([\'"])(' . self::NAME . ')\1/', $code, $m);
            foreach ($m[2] as $table) {
                $guarded[$table][$file] = true;
            }
            preg_match_all('/Seat\\\\Eveapi\\\\Models\\\\Sde\\\\(\w+)/', $code, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            foreach ($m as $hit) {
                $models['Seat\\Eveapi\\Models\\Sde\\' . $hit[1][0]][] = [$file, Source::lineOf($code, $hit[0][1])];
            }

            // Raw SQL and dotted names live in string literals.
            $strings = str_ends_with($file, '.blade.php') ? [] : Source::phpStrings($text);
            foreach ($strings as [$literal]) {
                preg_match_all('/\b(?:FROM|JOIN)\s+`?(\w+)`?(?:\s+(?:AS\s+)?(\w+))?/i', $literal, $m, PREG_SET_ORDER);
                foreach ($m as $hit) {
                    if (!empty($hit[2]) && !in_array(strtolower($hit[2]), self::SQL_WORDS, true)) {
                        $aliasOf[$hit[2]][$hit[1]] = true;
                    }
                }
            }
            $aliases = [];
            foreach ($aliasOf as $alias => $of) {
                if (count($of) === 1 && preg_match('/^' . self::NAME . '$/', (string) array_key_first($of))) {
                    $aliases[$alias] = (string) array_key_first($of);
                }
            }
            foreach ($strings as [$literal, $line]) {
                // Only the keywords ignore case: table names are camel case, and prose says "from every".
                preg_match_all('/\b(?i:FROM|JOIN)\s+`?(' . self::NAME . ')`?/', $literal, $m, PREG_SET_ORDER);
                foreach ($m as $hit) {
                    $tables[$hit[1]][] = [$file, $line];
                }
                preg_match_all('/(?<![\w.$>])(\w+)\.(\w+)\b/', $literal, $m, PREG_SET_ORDER);
                foreach ($m as [, $prefix, $column]) {
                    $table = $aliases[$prefix] ?? (preg_match('/^' . self::NAME . '$/', $prefix) ? $prefix : null);
                    if ($table !== null && $column !== '*') {
                        $dotted[$table][$column][] = [$file, $line];
                    }
                }
            }
        }

        foreach ($models as $class => $where) {
            if (!class_exists($class)) {
                $r->error('sde', $where[0][0], $where[0][1], "Uses $class, which this SeAT does not have.");
                continue;
            }
            $tables[(new $class())->getTable()][] = $where[0];
        }

        $missing = 0;
        foreach ($tables as $table => $where) {
            if (isset($columns[$table]) || isset($own[$table])) {
                continue;
            }
            [$file, $line] = $where[0];
            $missing++;
            if (isset($guarded[$table][$file])) {
                $r->notice('sde', $file, $line, "Reads $table, which this install does not have, only after checking hasTable().");
            } elseif (isset($registered[$table])) {
                $r->error('sde', $file, $line, "Reads $table, which the plugin registers as an SDE table, but eve:update:sde did not install it.");
            } else {
                $r->error('sde', $file, $line, "Reads $table, which is not in SeAT's SDE and which the plugin neither creates nor registers, so the query fails on every install.");
            }
        }
        $named = 0;
        foreach ($dotted as $table => $names) {
            if (!isset($columns[$table])) {
                continue;
            }
            foreach ($names as $column => $where) {
                $named++;
                if (!isset($columns[$table][strtolower($column)])) {
                    $r->error('sde', $where[0][0], $where[0][1], "Names $table.$column, but SeAT's $table has no column $column.");
                }
            }
        }
        $r->covered('sde', count($tables) . " SDE table(s) and $named column name(s) the code uses, against the SDE eve:update:sde installed");
    }
}
