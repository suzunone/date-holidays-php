<?php

namespace Tests\Suzunone\DateHolidays\Support;

use RuntimeException;

/**
 * PHPUnit
 */
class ProcessLimiter
{
    /**
     * Fetch the expected value.
     *
     * @var resource|null
     */
    private static $lockHandle = null;

    /**
     * Active-period handling.
     */
    public static function installForPhpUnitIsolation(): void
    {
        // PHPUnit
        if (!function_exists('__phpunit_run_isolated_test')) {
            return;
        }

        $limit = self::processLimit();

        // Disabled-period handling.
        if ($limit < 1) {
            return;
        }

        self::acquire($limit);

        // ProcessLimiter tests.
        register_shutdown_function(static function (): void {
            self::release();
        });
    }

    /**
     * Fetch the expected value.
     */
    private static function processLimit(): int
    {
        foreach (self::processLimitEnvNames() as $name) {
            $limit = self::processLimitFromEnv($name);

            if ($limit !== null) {
                return $limit;
            }
        }

        return 1;
    }

    /**
     * Return the expected value.
     *
     * @return list<string>
     */
    private static function processLimitEnvNames(): array
    {
        $names = [];

        if (PHP_SAPI === 'phpdbg') {
            $names[] = 'DATE_HOLIDAYS_TEST_PROCESS_LIMIT_PHPDBG';
        }

        if (extension_loaded('pcov')) {
            $names[] = 'DATE_HOLIDAYS_TEST_PROCESS_LIMIT_PCOV';
        }

        if (extension_loaded('xdebug')) {
            $names[] = 'DATE_HOLIDAYS_TEST_PROCESS_LIMIT_XDEBUG';
        }

        $names[] = 'DATE_HOLIDAYS_TEST_PROCESS_LIMIT';

        return $names;
    }

    /**
     * Fetch the expected value.
     */
    private static function processLimitFromEnv(string $name): ?int
    {
        $limit = getenv($name);

        if ($limit === false || $limit === '') {
            return null;
        }

        // Verifies the expected behavior.
        if (!is_numeric($limit)) {
            return 1;
        }

        return max(0, (int) $limit);
    }

    /**
     * Fetch the expected value.
     */
    private static function acquire(int $limit): void
    {
        $lockDir = sys_get_temp_dir() . '/date_holidays_phpunit_process_limiter';

        // Verifies the expected behavior.
        if (!is_dir($lockDir) && !mkdir($lockDir, 0777, true) && !is_dir($lockDir)) {
            throw new RuntimeException(sprintf('Cannot create process limiter lock directory: %s', $lockDir));
        }

        while (true) {
            // Fetch the expected value.
            for ($slot = 0; $slot < $limit; $slot++) {
                $handle = fopen($lockDir . '/slot-' . $slot . '.lock', 'c');

                if ($handle === false) {
                    continue;
                }

                if (flock($handle, LOCK_EX | LOCK_NB)) {
                    self::$lockHandle = $handle;

                    return;
                }

                // Fetch the expected value.
                fclose($handle);
            }

            // Verifies the expected behavior.
            usleep(50000);
        }
    }

    /**
     * Fetch the expected value.
     */
    private static function release(): void
    {
        if (self::$lockHandle === null) {
            return;
        }

        flock(self::$lockHandle, LOCK_UN);
        fclose(self::$lockHandle);
        self::$lockHandle = null;
    }
}
