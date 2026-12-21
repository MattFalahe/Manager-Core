<?php

declare(strict_types=1);

namespace Ecosystem\Checks;

use Ecosystem\Calls;
use Ecosystem\Plugin;
use Ecosystem\Report;

/**
 * Every Topics::publish() carries the fields its topic requires. Topics drops
 * an event that lacks one, and only a log line says so.
 *
 * The topic and the payload are followed through the file's own helpers to
 * where a caller names them. A payload partly built where the check cannot
 * see (another class, a loop) fails only on what it can see; the rest is a
 * note, never a guess.
 */
final class TopicFieldsCheck
{
    /** @param callable(string): ?array $describe Topics::describe of the Manager Core under test */
    public static function inspect(Plugin $p, Report $r, callable $describe, string $label): void
    {
        $files = array_filter($p->filesMatching('~^src/.*\.php$~'), fn ($f) => !str_ends_with($f, '.blade.php'));
        $checked = 0;
        $unnamed = [];
        $unseen = [];
        $shared = self::sharedConstants($p, $files);
        foreach ($files as $file) {
            $code = $p->read($file);
            if (!str_contains($code, 'Topics')) {
                continue;
            }
            $calls = new Calls($code, $shared);
            foreach ($calls->staticCalls('ManagerCore\\Topics', 'publish') as $call) {
                foreach ($calls->resolve($call, [['strings', 0, 'topic'], ['keys', 1, 'data']]) as $site) {
                    [$topic, $data] = $site['values'];
                    $where = $file . ':' . $site['line'];
                    if ($topic['unknown'] || $topic['lits'] === []) {
                        $unnamed[$where] = true;
                    }
                    foreach ($topic['lits'] as $name) {
                        $entry = $describe($name);
                        if ($entry === null) {
                            // An unknown topic is the manifest check's finding.
                            continue;
                        }
                        $checked++;
                        $missing = array_values(array_diff((array) ($entry['required'] ?? []), $data['keys']));
                        if ($missing === []) {
                            continue;
                        }
                        if ($data['unknown']) {
                            $unseen[] = "$where $name (" . implode(', ', $missing) . ')';
                            continue;
                        }
                        $r->error('topic-fields', $file, $site['line'], "Publishes $name without " . implode(', ', $missing)
                            . ", which $label requires, so Topics::publish drops every one.");
                    }
                }
            }
        }
        $r->covered('topic-fields', "$checked publish call(s) against the fields $label requires");
        if ($unnamed) {
            $r->notice('topic-fields', null, null, 'Topic built at run time, so its fields were not checked: ' . implode(', ', array_keys($unnamed)) . '.');
        }
        if ($unseen) {
            $r->notice('topic-fields', null, null, 'Payload partly built where the check cannot see, and the part it can see lacks a required field: ' . implode('; ', $unseen) . '.');
        }
    }

    /**
     * String constants with one value across the plugin, so self::TOPIC
     * resolves when a parent class in another file defines it.
     *
     * @param string[] $files
     * @return array<string, string>
     */
    private static function sharedConstants(Plugin $p, array $files): array
    {
        $seen = [];
        foreach ($files as $file) {
            $code = $p->read($file);
            if (!str_contains($code, 'const ')) {
                continue;
            }
            foreach ((new Calls($code))->constants() as $name => $value) {
                $seen[$name][$value] = true;
            }
        }

        return array_map(fn ($values) => (string) array_key_first($values), array_filter($seen, fn ($values) => count($values) === 1));
    }
}
