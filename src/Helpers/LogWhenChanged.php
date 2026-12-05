<?php

namespace ManagerCore\Helpers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * For a line every process start would otherwise repeat, such as what a
 * plugin registered while SeAT booted. SeAT starts a process for every
 * request, every scheduled command and every new queue worker, dozens a
 * minute, so the same line filled most of a debug log. It is written when
 * what it describes changes, and once a day besides, so each day's log
 * still shows it.
 */
final class LogWhenChanged
{
    const KEY_PREFIX = 'mc_logged:';

    const REPEAT_SECONDS = 86400;

    /**
     * @param string $key   names the line, the same for every start
     * @param mixed  $state what the line describes; any change logs it again
     * @return bool whether the line was written
     */
    public static function write(string $level, string $key, $state, string $message, array $context = []): bool
    {
        $signature = md5(serialize($state));
        try {
            if (Cache::get(self::KEY_PREFIX . $key) === $signature) {
                return false;
            }
            Cache::put(self::KEY_PREFIX . $key, $signature, self::REPEAT_SECONDS);
        } catch (\Throwable $e) {
            // With no cache to remember it by, every start logs it, as before.
        }

        Log::{$level}($message, $context);

        return true;
    }
}
