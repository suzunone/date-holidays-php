<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\Internal;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Internal\HijriCalendar;

/**
 * HijriCalendarTest tests.
 */
#[CoversClass(HijriCalendar::class)]
class HijriCalendarTest extends TestCase
{
    /**
     * Return the expected value.
     */
    public function test_getCalendar_returns_array(): void
    {
        $calendar = HijriCalendar::getCalendar();

        $this->assertIsArray($calendar);
        $this->assertNotEmpty($calendar);
    }

    /**
     * getCalendar
     */
    public function test_getCalendar_entries_are_arrays(): void
    {
        $calendar = HijriCalendar::getCalendar();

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
        $this->assertSame(1389, HijriCalendar::BASE_YEAR);
    }
}
