<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\CalEvents;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Internal\CalEvent;
use Suzunone\DateHolidays\CalEvents\HijriCalEvent;

/**
 * HijriCalEventTest tests.
 *
 * Verifies the expected behavior.
 * - = (1 Shawwal):
 *   https://www.islamicfinder.org/islamic-calendar/
 *   2024-04-10 (SA timezone), 2025-03-30
 * - = (10 Dhu al-Hijjah):
 *   2024-06-17 (SA timezone)
 */
#[CoversClass(HijriCalEvent::class)]
#[CoversClass(CalEvent::class)]
class HijriCalEventTest extends TestCase
{
    /**
     * Date handling.
     *
     * Shawwal101 = = 2024 -> 2024-04-10
     *
     * : https://www.islamicfinder.org/islamic-calendar/
     */
    public function test_inYear_eid_al_fitr_2024(): void
    {
        // Shawwal = 10
        $event = new HijriCalEvent(['fn' => 'islamic', 'month' => 10, 'day' => 1]);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        $this->assertSame(2024, $event->dates[0]->year);
        $this->assertSame(4, $event->dates[0]->month);
        $this->assertSame(10, $event->dates[0]->day);
    }

    /**
     * opts inYear
     */
    public function test_inYear_non_array_opts_skips(): void
    {
        $event = new HijriCalEvent(null);
        $event->inYear(2024);

        $this->assertCount(0, $event->dates);
    }

    /**
     * Verifies the expected behavior.
     *
     * HijriCalendar
     * Verifies the expected behavior.
     */
    public function test_inYear_out_of_range_year_skips(): void
    {
        $event = new HijriCalEvent(['fn' => 'islamic', 'month' => 1, 'day' => 1]);
        $event->inYear(2100); // Verifies the expected behavior.

        $this->assertCount(0, $event->dates);
    }

    /**
     * Date handling.
     */
    public function test_get_adds_minus0600_suffix(): void
    {
        $event = new HijriCalEvent(['fn' => 'islamic', 'month' => 10, 'day' => 1]);
        $event->inYear(2024);

        if (empty($event->dates)) {
            $this->markTestSkipped('HijriCalendar data not available for 2024');
        }

        $result = $event->get(null);

        $this->assertNotEmpty($result);
        $this->assertStringEndsWith(' -0600', $result[0]['date']);
    }

    /**
     * Timezone handling.
     */
    public function test_get_with_timezone(): void
    {
        $event = new HijriCalEvent(['fn' => 'islamic', 'month' => 10, 'day' => 1]);
        $event->inYear(2024);

        if (empty($event->dates)) {
            $this->markTestSkipped('HijriCalendar data not available for 2024');
        }

        $result = $event->get('Asia/Riyadh');

        $this->assertNotEmpty($result);
        $this->assertInstanceOf(\DateTimeImmutable::class, $result[0]['start']);
        $this->assertSame('Asia/Riyadh', $result[0]['start']->getTimezone()->getName());
        $this->assertSame('2024-04-09 21:00:00', $result[0]['start']->format('Y-m-d H:i:s'));
        $this->assertSame('2024-04-10 21:00:00', $result[0]['end']->format('Y-m-d H:i:s'));
    }

    /**
     * Date handling.
     */
    public function test_get_skips_filtered_dates(): void
    {
        $event = new HijriCalEvent(['fn' => 'islamic', 'month' => 10, 'day' => 1]);
        $event->inYear(2024);

        if (empty($event->dates)) {
            $this->markTestSkipped('HijriCalendar data not available for 2024');
        }

        foreach ($event->dates as $date) {
            $date->_filter = true;
        }

        $result = $event->get(null);
        $this->assertCount(0, $result);
    }

    /**
     * get() substitute
     */
    public function test_get_propagates_substitute_flag(): void
    {
        $event = new HijriCalEvent(['fn' => 'islamic', 'month' => 10, 'day' => 1]);
        $event->substitute = true;
        $event->inYear(2024);

        if (empty($event->dates)) {
            $this->markTestSkipped('HijriCalendar data not available for 2024');
        }

        $result = $event->get(null);
        $this->assertTrue($result[0]['substitute']);
    }

    /**
     * Filter behavior.
     */
    public function test_inYear_with_year_filter(): void
    {
        // Verifies the expected behavior.
        $event = new HijriCalEvent(['fn' => 'islamic', 'month' => 10, 'day' => 1, 'year' => 1446]);
        $event->inYear(2025);

        $this->assertCount(1, $event->dates);
        $date = $event->dates[0];
        $this->assertSame(2025, $date->year);
        $this->assertSame(3, $date->month);
        $this->assertSame(30, $date->day);
    }

    /**
     * Timezone handling.
     */
    public function test_get_with_invalid_timezone_does_not_throw(): void
    {
        $event = new HijriCalEvent(['fn' => 'islamic', 'month' => 10, 'day' => 1]);
        $event->inYear(2024);

        if (empty($event->dates)) {
            $this->markTestSkipped('HijriCalendar data not available for 2024');
        }

        // Timezone handling.
        $result = $event->get('Invalid/Timezone');
        $this->assertNotEmpty($result);
        $this->assertSame('UTC', $result[0]['start']->getTimezone()->getName());
        $this->assertSame('2024-04-09 18:00:00', $result[0]['start']->format('Y-m-d H:i:s'));
    }

    /**
     * Calendar lookup table.
     */
    public function test_inYear_unknown_month_skips(): void
    {
        $event = new HijriCalEvent(['fn' => 'islamic', 'month' => 0, 'day' => 1]);
        $event->inYear(2024);

        $this->assertCount(0, $event->dates);
    }
}
