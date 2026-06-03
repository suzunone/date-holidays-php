<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\CalEvents;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Internal\CalEvent;
use Suzunone\DateHolidays\CalEvents\ChineseCalEvent;
use Tests\Suzunone\DateHolidays\InvokeTrait;

/**
 * ChineseCalEventTest tests.
 *
 * Verifies the expected behavior.
 * - : https://www.hk.chinesenewyear.net/
 * Verifies the expected behavior.
 * - (solarterm=5): 2024-04-04
 *   https://www.timeanddate.com/calendar/china/2024
 */
#[CoversClass(ChineseCalEvent::class)]
#[CoversClass(CalEvent::class)]
class ChineseCalEventTest extends TestCase
{
    use InvokeTrait;

    /**
     * Timezone handling.
     *
     * @return array<string, array{string}>
     */
    public static function provideFnVariants(): array
    {
        return [
            'chinese' => ['chinese'],
            'korean' => ['korean'],
            'vietnamese' => ['vietnamese'],
        ];
    }

    /**
     * Gregorian calendar handling.
     */
    #[DataProvider('provideFnVariants')]
    public function test_inYear_new_year_for_each_fn(string $fn): void
    {
        $event = new ChineseCalEvent(['fn' => $fn, 'month' => 1, 'day' => 1]);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        $date = $event->dates[0];
        $this->assertSame(2024, $date->year);
        $this->assertSame(2, $date->month);
        $this->assertSame(10, $date->day);
    }

    /**
     * opts inYear
     */
    public function test_inYear_non_array_opts_skips(): void
    {
        $event = new ChineseCalEvent(null);
        $event->inYear(2024);

        $this->assertCount(0, $event->dates);
    }

    /**
     * Date handling.
     *
     * : https://www.hk.chinesenewyear.net/
     * Verifies the expected behavior.
     */
    public function test_chinese_new_year_2024(): void
    {
        $event = new ChineseCalEvent(['fn' => 'chinese', 'month' => 1, 'day' => 1]);
        $event->inYear(2024);

        $this->assertNotEmpty($event->dates);
        $date = $event->dates[0];
        $this->assertSame(2024, $date->year);
        $this->assertSame(2, $date->month);
        $this->assertSame(10, $date->day);
    }

    /**
     * Date handling.
     *
     * : https://www.timeanddate.com/calendar/china/2024
     * Verifies the expected behavior.
     */
    public function test_qingming_2024(): void
    {
        $event = new ChineseCalEvent(['fn' => 'chinese', 'solarterm' => 5]);
        $event->inYear(2024);

        $this->assertNotEmpty($event->dates);
        $date = $event->dates[0];
        $this->assertSame(2024, $date->year);
        $this->assertSame(4, $date->month);
        $this->assertSame(4, $date->day);
    }

    /**
     * Calculate the expected value.
     *
     * 2024-02-10KST
     */
    public function test_korean_new_year_2024(): void
    {
        $event = new ChineseCalEvent(['fn' => 'korean', 'month' => 1, 'day' => 1]);
        $event->inYear(2024);

        $this->assertNotEmpty($event->dates);
        $date = $event->dates[0];
        $this->assertSame(2024, $date->year);
        $this->assertSame(2, $date->month);
    }

    /**
     * Calculate the expected value.
     */
    public function test_vietnamese_new_year_2024(): void
    {
        $event = new ChineseCalEvent(['fn' => 'vietnamese', 'month' => 1, 'day' => 1]);
        $event->inYear(2024);

        $this->assertNotEmpty($event->dates);
        $date = $event->dates[0];
        $this->assertSame(2024, $date->year);
        $this->assertSame(2, $date->month);
    }

    /**
     * solarterm day
     *
     * solarterm=5+ day=2 ->
     */
    public function test_solarterm_with_day_offset(): void
    {
        $event = new ChineseCalEvent(['fn' => 'chinese', 'solarterm' => 5, 'day' => 2]);
        $event->inYear(2024);

        $this->assertNotEmpty($event->dates);
        $date = $event->dates[0];
        $this->assertSame(2024, $date->year);
        $this->assertSame(4, $date->month);
        $this->assertSame(5, $date->day); // Verifies the expected behavior.
    }

    /**
     * Date handling.
     */
    public function test_inYear_with_leap_month(): void
    {
        $event = new ChineseCalEvent(['fn' => 'chinese', 'month' => 2, 'day' => 1, 'leapMonth' => true]);
        $event->inYear(2023);

        $this->assertCount(1, $event->dates);
        $date = $event->dates[0];
        $this->assertSame(2023, $date->year);
        $this->assertSame(3, $date->month);
        $this->assertSame(22, $date->day);
    }

    /**
     * Date handling.
     */
    public function test_inYear_year_mismatch_retries(): void
    {
        // Gregorian calendar handling.
        // Verify the expected behavior.
        $event = new ChineseCalEvent(['fn' => 'chinese', 'month' => 12, 'day' => 1]);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        $date = $event->dates[0];
        $this->assertSame(2024, $date->year);
        $this->assertSame(12, $date->month);
        $this->assertSame(31, $date->day);
    }

    /**
     * Calculate the expected value.
     *
     * Verifies the expected behavior.
     */
    public function test_inYear_lunar_new_year_eve_retries_previous_lunar_year(): void
    {
        $event = new ChineseCalEvent(['fn' => 'chinese', 'month' => 12, 'day' => 30]);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        $date = $event->dates[0];
        $this->assertSame(2024, $date->year);
        $this->assertSame(2, $date->month);
        $this->assertSame(9, $date->day);
    }

    /**
     * Leap-month or leap-year handling.
     *
     * Leap-month or leap-year handling.
     */
    public function test_inYear_leap_month_2020(): void
    {
        $regularMonth = new ChineseCalEvent(['fn' => 'chinese', 'month' => 4, 'day' => 1]);
        $regularMonth->inYear(2020);

        $this->assertNotEmpty($regularMonth->dates);
        $date = $regularMonth->dates[0];
        $this->assertSame(2020, $date->year);
        $this->assertSame(4, $date->month);
        $this->assertSame(23, $date->day);

        $leapMonth = new ChineseCalEvent(['fn' => 'chinese', 'month' => 4, 'day' => 1, 'leapMonth' => true]);
        $leapMonth->inYear(2020);

        $this->assertNotEmpty($leapMonth->dates);
        $date = $leapMonth->dates[0];
        $this->assertSame(2020, $date->year);
        $this->assertSame(5, $date->month);
        $this->assertSame(23, $date->day);
    }

    /**
     * Julian day handling.
     *
     * Julian day handling.
     */
    public function test_jdeToGregorian_julian_calendar_path(): void
    {
        $event = new ChineseCalEvent(['fn' => 'chinese', 'month' => 1, 'day' => 1]);
        // Gregorian calendar handling.
        $result = $this->invokeExecuteMethod($event, 'jdeToGregorian', [2299000.0]);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('year', $result);
        $this->assertArrayHasKey('month', $result);
        $this->assertArrayHasKey('day', $result);
    }

    /**
     * sunReachesLongitude $diff < -180
     *
     * Solar longitude calculation.
     */
    public function test_sunReachesLongitude_diff_less_than_minus_180(): void
    {
        $event = new ChineseCalEvent(['fn' => 'chinese', 'month' => 1, 'day' => 1]);
        // Solar longitude calculation.
        $result = $this->invokeExecuteMethod($event, 'sunReachesLongitude', [2024, 359.0]);

        $this->assertIsFloat($result);
        $this->assertGreaterThan(0, $result);
    }

    /**
     * New moon calculation.
     */
    public function test_chineseMonthStart_uses_new_moon_fallback_for_out_of_range_month(): void
    {
        $event = new ChineseCalEvent(['fn' => 'chinese', 'month' => 1, 'day' => 1]);
        $newYearJde = $this->invokeExecuteMethod($event, 'chineseNewYear', [2024]);

        $result = $this->invokeExecuteMethod($event, 'chineseMonthStart', [$newYearJde, 20, false]);

        $this->assertIsFloat($result);
        $this->assertGreaterThan($newYearJde, $result);
    }
}
