<?php

namespace ManagerCore\Tests\Structure;

use PHPUnit\Framework\TestCase;

/**
 * A Watchdog post shows each key of an alert's context as a field name, so a
 * key the lang file has no name for reaches Discord or Slack as the raw key.
 */
class WatchdogFieldsTest extends TestCase
{
    private const WATCHDOG = __DIR__ . '/../../src/Services/Watchdog/';
    private const LABELS = __DIR__ . '/../../src/Resources/lang/en/watchdog.php';

    /** @return array<string, string[]> every key a context array is written with, and the files that write it */
    private static function contextKeys(): array
    {
        $keys = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::WATCHDOG, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (!str_ends_with($file->getPathname(), '.php')) {
                continue;
            }
            foreach (self::keysIn(file_get_contents($file->getPathname())) as $key) {
                $keys[$key][] = basename($file->getPathname());
            }
        }
        ksort($keys);

        return $keys;
    }

    /**
     * The keys of each `'context' => [...]` in a file: every string on the key
     * side of an element, which takes in a key picked by a ternary as well.
     *
     * @return string[]
     */
    private static function keysIn(string $source): array
    {
        $tokens = array_values(array_filter(
            token_get_all($source),
            fn ($token) => !is_array($token) || !in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)
        ));

        $keys = [];
        $count = count($tokens);
        for ($at = 0; $at < $count - 2; $at++) {
            $token = $tokens[$at];
            if (!is_array($token) || $token[0] !== T_CONSTANT_ENCAPSED_STRING || trim($token[1], '\'"') !== 'context'
                || !is_array($tokens[$at + 1]) || $tokens[$at + 1][0] !== T_DOUBLE_ARROW || $tokens[$at + 2] !== '[') {
                continue;
            }

            $depth = 0;
            $keySide = true;
            $element = [];
            for ($i = $at + 2; $i < $count; $i++) {
                $t = $tokens[$i];
                if ($t === '[' || $t === '(') {
                    $depth++;
                    if ($depth === 1) {
                        continue;
                    }
                } elseif ($t === ']' || $t === ')') {
                    $depth--;
                    if ($depth === 0) {
                        break;
                    }
                }
                if ($depth === 1 && $t === ',') {
                    $keySide = true;
                    $element = [];
                    continue;
                }
                if ($depth === 1 && is_array($t) && $t[0] === T_DOUBLE_ARROW) {
                    array_push($keys, ...$element);
                    $keySide = false;
                    continue;
                }
                if ($keySide && is_array($t) && $t[0] === T_CONSTANT_ENCAPSED_STRING) {
                    $element[] = trim($t[1], '\'"');
                }
            }
        }

        return $keys;
    }

    public function test_the_scan_finds_the_context_keys_of_every_check(): void
    {
        $keys = self::contextKeys();

        foreach (['last_scheduled_refresh_age_min', 'newest_price_age_min', 'total_cached_rows', 'failing_count',
                     'failure_count', 'update_count', 'unavailable_providers', 'fired_at'] as $key) {
            $this->assertArrayHasKey($key, $keys, "the scan missed {$key}, so it would miss a new key too");
        }
    }

    public function test_every_context_key_has_a_field_name(): void
    {
        $labels = (require self::LABELS)['fields'];

        $missing = [];
        foreach (self::contextKeys() as $key => $files) {
            if (!is_string($labels[$key] ?? null) || trim($labels[$key]) === '') {
                $missing[] = $key . ' (' . implode(', ', array_unique($files)) . ')';
            }
        }

        $this->assertSame([], $missing, 'These context keys would be posted as raw keys. Name them in lang/en/watchdog.php.');
    }

    public function test_both_posts_take_their_field_names_from_the_lang_file(): void
    {
        $service = file_get_contents(self::WATCHDOG . 'WatchdogService.php');

        $this->assertMatchesRegularExpression("/'name'\s*=>\s*\\\$this->fieldLabel\(/", $service, 'Discord fields');
        $this->assertMatchesRegularExpression("/'title'\s*=>\s*\\\$this->fieldLabel\(/", $service, 'Slack fields');
        $this->assertDoesNotMatchRegularExpression("/=>\s*\(string\)\s*\\\$k,/", $service, 'a field named by its raw key');
    }
}
