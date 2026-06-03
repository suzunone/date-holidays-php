<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\CalEvents;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Internal\CalEvent;
use Suzunone\DateHolidays\CalEvents\HebrewCalEvent;

/**
 * HebrewCalEventTest tests.
 *
 * Verifies the expected behavior.
 * - https://www.hebcal.com/converter
 * - (1 Nisan): 2024-04-23, 2025-04-13
 * - (1 Tishrei): 2024-10-03, 2025-09-23
 */
#[CoversClass(HebrewCalEvent::class)]
#[CoversClass(CalEvent::class)]
class HebrewCalEventTest extends TestCase
{
    /**
     * inYear opts
     */
    public function test_inYear_non_array_opts_skips(): void
    {
        $event = new HebrewCalEvent(null);
        $event->inYear(2024);

        $this->assertCount(0, $event->dates);
    }

    /**
     * Return the expected value.
     *
     * : https://www.hebcal.com/converter
     * 1=Nisan(4), 7=Tishrei(10)
     */
    public function test_nisan_month1_april_2024(): void
    {
        $event = new HebrewCalEvent(['fn' => 'hebrew', 'month' => 1, 'day' => 1]);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        $this->assertSame(2024, $event->dates[0]->year);
        $this->assertSame(4, $event->dates[0]->month);
        $this->assertSame(9, $event->dates[0]->day);
    }

    /**
     * Return the expected value.
     *
     * : https://www.hebcal.com/converter
     * Verifies the expected behavior.
     */
    public function test_rosh_hashana_month7_october_2024(): void
    {
        $event = new HebrewCalEvent(['fn' => 'hebrew', 'month' => 7, 'day' => 1]);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        $this->assertSame(2024, $event->dates[0]->year);
        $this->assertSame(10, $event->dates[0]->month);
        $this->assertSame(3, $event->dates[0]->day);
    }

    /**
     * Date handling.
     */
    public function test_get_adds_minus0600_suffix(): void
    {
        $event = new HebrewCalEvent(['fn' => 'hebrew', 'month' => 1, 'day' => 1]);
        $event->inYear(2024);

        if (empty($event->dates)) {
            $this->markTestSkipped('HebrewCalendar data not available for 2024');
        }

        $result = $event->get(null);

        $this->assertNotEmpty($result);
        $this->assertStringEndsWith(' -0600', $result[0]['date']);
    }

    /**
     * Date handling.
     */
    public function test_get_skips_filtered_dates(): void
    {
        $event = new HebrewCalEvent(['fn' => 'hebrew', 'month' => 1, 'day' => 1]);
        $event->inYear(2024);

        if (empty($event->dates)) {
            $this->markTestSkipped('HebrewCalendar data not available for 2024');
        }

        foreach ($event->dates as $date) {
            $date->_filter = true;
        }

        $result = $event->get(null);
        $this->assertCount(0, $result);
    }

    /**
     * Timezone handling.
     */
    public function test_get_with_timezone(): void
    {
        $event = new HebrewCalEvent(['fn' => 'hebrew', 'month' => 1, 'day' => 1]);
        $event->inYear(2024);

        if (empty($event->dates)) {
            $this->markTestSkipped('HebrewCalendar data not available for 2024');
        }

        $result = $event->get('Asia/Jerusalem');

        $this->assertNotEmpty($result);
        $this->assertInstanceOf(\DateTimeImmutable::class, $result[0]['start']);
        $this->assertSame('Asia/Jerusalem', $result[0]['start']->getTimezone()->getName());
        $this->assertSame('2024-04-08 21:00:00', $result[0]['start']->format('Y-m-d H:i:s'));
        $this->assertSame('2024-04-09 21:00:00', $result[0]['end']->format('Y-m-d H:i:s'));
    }

    /**
     * get() substitute
     */
    public function test_get_propagates_substitute_flag(): void
    {
        $event = new HebrewCalEvent(['fn' => 'hebrew', 'month' => 1, 'day' => 1]);
        $event->substitute = true;
        $event->inYear(2024);

        if (empty($event->dates)) {
            $this->markTestSkipped('HebrewCalendar data not available for 2024');
        }

        $result = $event->get(null);
        $this->assertTrue($result[0]['substitute']);
    }

    /**
     * Date handling.
     */
    public function test_get_propagates_date_substitute_flag(): void
    {
        $event = new HebrewCalEvent(['fn' => 'hebrew', 'month' => 1, 'day' => 1]);
        $event->inYear(2024);

        if (empty($event->dates)) {
            $this->markTestSkipped('HebrewCalendar data not available for 2024');
        }

        $event->dates[0]->substitute = true;

        $result = $event->get(null);
        $this->assertTrue($result[0]['substitute']);
    }

    /**
     * Timezone handling.
     */
    public function test_get_with_invalid_timezone_does_not_throw(): void
    {
        $event = new HebrewCalEvent(['fn' => 'hebrew', 'month' => 1, 'day' => 1]);
        $event->inYear(2024);

        if (empty($event->dates)) {
            $this->markTestSkipped('HebrewCalendar data not available for 2024');
        }

        $result = $event->get('Invalid/Timezone');
        $this->assertNotEmpty($result);
        $this->assertSame('UTC', $result[0]['start']->getTimezone()->getName());
        $this->assertSame('2024-04-08 18:00:00', $result[0]['start']->format('Y-m-d H:i:s'));
    }

    /**
     * Verifies the expected behavior.
     */
    public function test_inYear_out_of_range_skips(): void
    {
        $event = new HebrewCalEvent(['fn' => 'hebrew', 'month' => 1, 'day' => 1]);
        $event->inYear(2200); // Verifies the expected behavior.

        $this->assertCount(0, $event->dates);
    }

    /**
     * Filter behavior.
     */
    public function test_inYear_with_year_filter(): void
    {
        // 5784 Tishrei 1 2023-09-16
        $event = new HebrewCalEvent(['fn' => 'hebrew', 'month' => 7, 'day' => 1, 'year' => 5784]);
        $event->inYear(2023);

        $this->assertCount(1, $event->dates);
        $date = $event->dates[0];
        $this->assertSame(2023, $date->year);
        $this->assertSame(9, $date->month);
        $this->assertSame(16, $date->day);
    }

    /**
     * Calendar lookup table.
     */
    public function test_inYear_unknown_month_skips(): void
    {
        $event = new HebrewCalEvent(['fn' => 'hebrew', 'month' => 0, 'day' => 1]);
        $event->inYear(2024);

        $this->assertCount(0, $event->dates);
    }
}
