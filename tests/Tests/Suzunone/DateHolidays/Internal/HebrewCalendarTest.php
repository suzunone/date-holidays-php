<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\Internal;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Internal\HebrewCalendar;

/**
 * HebrewCalendarTest tests.
 */
#[CoversClass(HebrewCalendar::class)]
class HebrewCalendarTest extends TestCase
{
    /**
     * Return the expected value.
     */
    public function test_getCalendar_returns_array(): void
    {
        $calendar = HebrewCalendar::getCalendar();

        $this->assertIsArray($calendar);
        $this->assertNotEmpty($calendar);
    }

    /**
     * getCalendar
     */
    public function test_getCalendar_entries_are_arrays(): void
    {
        $calendar = HebrewCalendar::getCalendar();

        foreach (array_slice($calendar, 0, 5, true) as $year => $months) {
            $this->assertIsInt($year);
            $this->assertIsArray($months);
        }
    }

    /**
     * BASE_YEAR
     */
    public function test_base_year_constant(): void
    {
        $this->assertSame(5729, HebrewCalendar::BASE_YEAR);
    }

    /**
     * MONTHS
     */
    public function test_months_constant(): void
    {
        $this->assertSame(13, HebrewCalendar::MONTHS);
    }
}
