<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\CalEvents;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Internal\CalEvent;
use Suzunone\DateHolidays\CalEvents\JulianCalEvent;

/**
 * JulianCalEventTest tests.
 *
 * Verifies the expected behavior.
 * Gregorian calendar handling.
 *   https://en.wikipedia.org/wiki/Julian_calendar#Gregorian_calendar
 * Gregorian calendar handling.
 */
#[CoversClass(JulianCalEvent::class)]
#[CoversClass(CalEvent::class)]
class JulianCalEventTest extends TestCase
{
    // =========================================================================
    // inYear -
    // =========================================================================

    /**
     * Gregorian calendar handling.
     *
     * : https://en.wikipedia.org/wiki/Julian_calendar
     * Julian December 25, 2024 = Gregorian January 7, 2025.
     */
    public function test_inYear_julian_christmas_2024_becomes_gregorian_jan7_2025(): void
    {
        $event = new JulianCalEvent(['month' => 12, 'day' => 25]);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        $this->assertSame(2025, $event->dates[0]->year);
        $this->assertSame(1, $event->dates[0]->month);
        $this->assertSame(7, $event->dates[0]->day);
    }

    /**
     * Date handling.
     *
     * : Julian January 1, 2024 = Gregorian January 14, 2024.
     */
    public function test_inYear_julian_new_year_2024(): void
    {
        $event = new JulianCalEvent(['month' => 1, 'day' => 1]);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        // Gregorian calendar handling.
        $this->assertSame(1, $event->dates[0]->month);
        $this->assertSame(14, $event->dates[0]->day);
    }

    /**
     * inYear dates
     */
    public function test_inYear_accumulates_dates(): void
    {
        $event = new JulianCalEvent(['month' => 12, 'day' => 25]);
        $event->inYear(2023)->inYear(2024);

        $this->assertCount(2, $event->dates);
    }

    // =========================================================================
    // Filter behavior.
    // =========================================================================

    /**
     * Date handling.
     */
    public function test_inYear_with_matching_year(): void
    {
        $event = new JulianCalEvent(['year' => 2024, 'month' => 12, 'day' => 25]);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
    }

    /**
     * Date handling.
     */
    public function test_inYear_skips_when_year_mismatch(): void
    {
        $event = new JulianCalEvent(['year' => 2022, 'month' => 12, 'day' => 25]);
        $event->inYear(2024);

        $this->assertCount(0, $event->dates);
    }

    // =========================================================================
    // inYear - opts
    // =========================================================================

    /**
     * Return the expected value.
     */
    public function test_inYear_returns_self_when_opts_not_array(): void
    {
        // opts=null CalEvent opts null
        $event = new JulianCalEvent(null);
        $result = $event->inYear(2024);

        $this->assertSame($event, $result);
        $this->assertCount(0, $event->dates);
    }

    // =========================================================================
    // offset
    // =========================================================================

    /**
     * Convert the value.
     */
    public function test_inYear_applies_offset(): void
    {
        $event = new JulianCalEvent(['month' => 12, 'day' => 25, 'offset' => 1]);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        // offset=1 1 7 +1 = 1 8
        $this->assertSame(8, $event->dates[0]->day);
    }

    // =========================================================================
    // Julian day handling.
    // =========================================================================

    /**
     * Gregorian calendar handling.
     *
     * : https://www.timeanddate.com/calendar/julian-calendar.html
     *
     * @return array<string, array{int, int, int, int}>
     */
    public static function julianChristmasProvider(): array
    {
        return [
            // [julianYear, gregYear, gregMonth, gregDay]
            '2023 年のユリウス暦 12/25' => [2023, 2024, 1, 7],
            '2024 年のユリウス暦 12/25' => [2024, 2025, 1, 7],
        ];
    }

    /**
     * Date handling.
     *
     * @param int $julianYear Value.
     * @param int $expectedYear Value.
     * @param int $expectedMonth Value.
     * @param int $expectedDay Value.
     */
    #[DataProvider('julianChristmasProvider')]
    public function test_inYear_julian_christmas_conversion(
        int $julianYear,
        int $expectedYear,
        int $expectedMonth,
        int $expectedDay
    ): void {
        $event = new JulianCalEvent(['month' => 12, 'day' => 25]);
        $event->inYear($julianYear);

        $this->assertCount(1, $event->dates);
        $this->assertSame($expectedYear, $event->dates[0]->year);
        $this->assertSame($expectedMonth, $event->dates[0]->month);
        $this->assertSame($expectedDay, $event->dates[0]->day);
    }
}
