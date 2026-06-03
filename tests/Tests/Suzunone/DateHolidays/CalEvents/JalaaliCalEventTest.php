<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\CalEvents;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Internal\CalEvent;
use Suzunone\DateHolidays\CalEvents\JalaaliCalEvent;
use Tests\Suzunone\DateHolidays\InvokeTrait;

/**
 * JalaaliCalEventTest tests.
 *
 * Verifies the expected behavior.
 * - https://www.time.ir/
 * - (1 Farvardin = ):
 *   2024-03-20, 2025-03-21
 * - (13 Farvardin):
 *   2024-04-01
 */
#[CoversClass(JalaaliCalEvent::class)]
#[CoversClass(CalEvent::class)]
class JalaaliCalEventTest extends TestCase
{
    use InvokeTrait;

    /**
     * Calculate the expected value.
     *
     * : https://www.time.ir/
     * Gregorian calendar handling.
     * Verifies the expected behavior.
     */
    public function test_nowruz_computes_date(): void
    {
        $event = new JalaaliCalEvent(['fn' => 'jalaali', 'month' => 1, 'day' => 1]);
        $event->inYear(2024);

        // Calculate the expected value.
        $this->assertNotEmpty($event->dates);
        // Date handling.
        $this->assertSame(3, $event->dates[0]->month);
    }

    /**
     * Calculate the expected value.
     *
     * : https://www.time.ir/
     */
    public function test_sizdah_bedar_computes_date(): void
    {
        $event = new JalaaliCalEvent(['fn' => 'jalaali', 'month' => 1, 'day' => 13]);
        $event->inYear(2024);

        $this->assertNotEmpty($event->dates);
        // Date handling.
        $this->assertSame(4, $event->dates[0]->month);
        $this->assertEqualsWithDelta(1, $event->dates[0]->day, 1);
    }

    /**
     * opts inYear
     */
    public function test_inYear_non_array_opts_skips(): void
    {
        $event = new JalaaliCalEvent(null);
        $event->inYear(2024);

        $this->assertCount(0, $event->dates);
    }

    /**
     * Filter behavior.
     *
     * Gregorian calendar handling.
     */
    public function test_inYear_with_matching_jalaali_year(): void
    {
        // Gregorian calendar handling.
        $event = new JalaaliCalEvent(['fn' => 'jalaali', 'month' => 1, 'day' => 1, 'year' => 1402]);
        $event->inYear(2024);

        $this->assertNotEmpty($event->dates);
        $this->assertSame(3, $event->dates[0]->month);
    }

    /**
     * Filter behavior.
     */
    public function test_inYear_with_non_matching_jalaali_year(): void
    {
        // Gregorian calendar handling.
        $event = new JalaaliCalEvent(['fn' => 'jalaali', 'month' => 1, 'day' => 1, 'year' => 1400]);
        $event->inYear(2024);

        $this->assertCount(0, $event->dates);
    }

    /**
     * offset
     *
     * 1 Farvardin 2024 (2024-03-20) + 5 days = 2024-03-25
     */
    public function test_inYear_with_offset(): void
    {
        $event = new JalaaliCalEvent(['fn' => 'jalaali', 'month' => 1, 'day' => 1, 'offset' => 5]);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        // Calculate the expected value.
        $this->assertEqualsWithDelta(25, $event->dates[0]->day, 1);
        $this->assertSame(3, $event->dates[0]->month);
    }

    /**
     * Gregorian calendar handling.
     *
     * @see https://en.wikipedia.org/wiki/Julian_day
     * : Jean Meeus "Astronomical Algorithms" 2nd ed., Chapter 7
     */
    public function test_g2d_pre_gregorian_branch(): void
    {
        $event = new JalaaliCalEvent(['fn' => 'jalaali', 'month' => 1, 'day' => 1]);

        // Date handling.
        // 100011: JD = 2086308 < 2299160
        $jd = $this->invokeExecuteMethod($event, 'g2d', [1000, 1, 1]);
        $this->assertIsInt($jd);
        $this->assertLessThan(2299161, $jd);
    }

    /**
     * Gregorian calendar handling.
     */
    public function test_d2g_pre_gregorian_branch(): void
    {
        $event = new JalaaliCalEvent(['fn' => 'jalaali', 'month' => 1, 'day' => 1]);

        // Gregorian calendar handling.
        $result = $this->invokeExecuteMethod($event, 'd2g', [2086308]);
        $this->assertArrayHasKey('gy', $result);
        $this->assertArrayHasKey('gm', $result);
        $this->assertArrayHasKey('gd', $result);
        // Date handling.
        $this->assertEqualsWithDelta(1000, $result['gy'], 2);
    }

    /**
     * Convert the value.
     */
    public function test_d2j_basic(): void
    {
        $event = new JalaaliCalEvent(['fn' => 'jalaali', 'month' => 1, 'day' => 1]);

        // Gregorian calendar handling.
        $jd = $this->invokeExecuteMethod($event, 'g2d', [2024, 3, 20]);
        $result = $this->invokeExecuteMethod($event, 'd2j', [$jd]);
        $this->assertArrayHasKey('jy', $result);
        $this->assertSame(1, $result['jm']);
    }

    /**
     * Date handling.
     *
     * : Jean Meeus "Astronomical Algorithms" 2nd ed.
     * Gregorian calendar handling.
     */
    public function test_d2j_pre_nowruz_branch(): void
    {
        $event = new JalaaliCalEvent(['fn' => 'jalaali', 'month' => 1, 'day' => 1]);

        // Gregorian calendar handling.
        $jd = $this->invokeExecuteMethod($event, 'g2d', [2024, 1, 15]);
        $result = $this->invokeExecuteMethod($event, 'd2j', [$jd]);
        $this->assertArrayHasKey('jy', $result);
        // Verifies the expected behavior.
        $this->assertSame(1402, $result['jy']);
        $this->assertGreaterThan(6, $result['jm']);
    }

    /**
     * j2d() > 6
     *
     * : jalaali-js
     */
    public function test_j2d_month_greater_than_6(): void
    {
        $event = new JalaaliCalEvent(['fn' => 'jalaali', 'month' => 7, 'day' => 1]);
        $event->inYear(2024);

        // Gregorian calendar handling.
        $this->assertNotEmpty($event->dates);
        $this->assertSame(9, $event->dates[0]->month);
    }

    /**
     * jalCal() break table
     *
     * jalaali-js : Jalali year 5 jump
     * Jalali year -29 leap=-1
     */
    public function test_jalCal_boundary_year_adjustments(): void
    {
        $event = new JalaaliCalEvent(['fn' => 'jalaali', 'month' => 1, 'day' => 1]);

        $jumpAdjustment = $this->invokeExecuteMethod($event, 'jalCal', [5]);
        $leapAdjustment = $this->invokeExecuteMethod($event, 'jalCal', [-29]);

        $this->assertSame(['leap' => 1, 'gy' => 626, 'march' => 22], $jumpAdjustment);
        $this->assertSame(['leap' => 4, 'gy' => 592, 'march' => 20], $leapAdjustment);
    }

    /**
     * d2j()
     */
    public function test_d2j_pre_nowruz_after_jalaali_leap_year(): void
    {
        $event = new JalaaliCalEvent(['fn' => 'jalaali', 'month' => 1, 'day' => 1]);

        $jd = $this->invokeExecuteMethod($event, 'g2d', [1903, 1, 15]);
        $result = $this->invokeExecuteMethod($event, 'd2j', [$jd]);

        $this->assertSame(['jy' => 1281, 'jm' => 10, 'jd' => 23], $result);
    }
}
