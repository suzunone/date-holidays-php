<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Large;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Holidays;

/**
 * HolidaysFixtureTest tests.
 *
 * @source date-holidays/test/fixtures/
 *   https://github.com/commenthol/date-holidays
 */
#[CoversNothing]
#[Large]
class HolidaysFixtureTest extends TestCase
{
    /**
     * HolidaysFixtureTest tests.
     *
     * @return \Generator<string, array{string, string|null, string|null, int, string}>
     */
    public static function provideFixtures(): \Generator
    {
        $fixtureDir = dirname(__DIR__, 4) . '/tests/fixtures/';
        $files = glob($fixtureDir . '*.json');

        if ($files === false) {
            throw new \RuntimeException("Could not read fixture directory: {$fixtureDir}");
        }

        sort($files);

        foreach ($files as $file) {
            $key = pathinfo($file, PATHINFO_FILENAME);

            if (!preg_match('/^(?<code>.+)-(?<year>\d{4})$/', $key, $matches)) {
                throw new \RuntimeException("Invalid fixture file name: {$file}");
            }

            $parts = explode('-', $matches['code']);
            $year = (int) $matches['year'];
            $cc = $parts[0] ?? null;
            $state = $parts[1] ?? null;
            $region = $parts[2] ?? null;

            if ($cc === null || isset($parts[3])) {
                throw new \RuntimeException("Invalid fixture code in file name: {$file}");
            }

            yield $key => [$cc, $state, $region, $year, $file];
        }
    }

    /**
     * fixtures/ getHolidays()
     *
     * Date handling.
     * Verify the expected behavior.
     *
     * @source date-holidays/test/fixtures/ https://github.com/commenthol/date-holidays
     *
     * @param string $country Country code or split-name array.
     * @param string|null $state State code.
     * @param string|null $region Region code.
     * @param int $year Target Gregorian year.
     * @param string $fixture Value.
     */
    #[DataProvider('provideFixtures')]
    public function test_getHolidays_matches_fixture(
        string $country,
        ?string $state,
        ?string $region,
        int $year,
        string $fixture
    ): void {
        $json = file_get_contents($fixture);

        if ($json === false) {
            throw new \RuntimeException("Could not read fixture file: {$fixture}");
        }

        $expected = json_decode($json, true);

        if (!is_array($expected)) {
            throw new \RuntimeException("Invalid fixture JSON: {$fixture}");
        }

        // state/region
        // HolidaysFixtureTest tests.
        // HolidaysFixtureTest tests.
        $hd = new Holidays($country);

        if ($state !== null) {
            $states = $hd->getStates($country);
            if ($states === null || !array_key_exists($state, $states)) {
                $this->markTestSkipped(
                    "State '{$state}' does not exist in current data for {$country} — fixture is from an older data version."
                );
            }
        }

        if ($region !== null) {
            $regions = $hd->getRegions($country, $state);
            if ($regions === null || !array_key_exists($region, $regions)) {
                $this->markTestSkipped(
                    "Region '{$region}' does not exist in current data for {$country}-{$state} — fixture is from an older data version."
                );
            }
        }

        $hd->init($country, $state, $region);
        $result = $hd->getHolidays($year);

        // Holiday behavior.
        $this->assertCount(
            count($expected),
            $result,
            "Holiday count mismatch for {$country}" . ($state ? "-{$state}" : '') . " {$year}"
        );

        // Date handling.
        // Holiday behavior.
        // Verifies the expected behavior.
        foreach ($expected as $exp) {
            $expDate = $exp['date'];
            $expName = $exp['name'];
            $expType = $exp['type'];

            // date
            $matchingResults = array_filter($result, fn ($r) => $r['date'] === $expDate);

            $this->assertNotEmpty(
                $matchingResults,
                "Date '{$expDate}' not found in result for {$country} {$year}"
            );

            // Verifies the expected behavior.
            $nameMatched = array_filter($matchingResults, fn ($r) => $r['name'] === $expName);
            $this->assertNotEmpty(
                $nameMatched,
                "Name '{$expName}' on '{$expDate}' not found for {$country} {$year}"
            );

            // Verify the expected behavior.
            $matched = array_values($nameMatched)[0];
            $this->assertSame(
                $expType,
                $matched['type'],
                "Type mismatch for '{$expName}' on '{$expDate}' for {$country} {$year}"
            );
        }
    }
}
