<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\Internal;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Internal\CalDate;

/**
 * CalDateTest tests.
 *
 * Verifies the expected behavior.
 * - : https://www.timeanddate.com/calendar/
 * Gregorian calendar handling.
 */
#[CoversClass(CalDate::class)]
class CalDateTest extends TestCase
{
    // =========================================================================
    // Verifies the expected behavior.
    // =========================================================================

    /**
     * Verifies the expected behavior.
     */
    public function test_construct_with_array(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 3, 'day' => 15, 'hour' => 10, 'minute' => 30, 'second' => 45]);

        $this->assertSame(2024, $cd->year);
        $this->assertSame(3, $cd->month);
        $this->assertSame(15, $cd->day);
        $this->assertSame(10, $cd->hour);
        $this->assertSame(30, $cd->minute);
        $this->assertSame(45, $cd->second);
        $this->assertSame(24, $cd->duration);
        $this->assertFalse($cd->substitute);
        $this->assertFalse($cd->_filter);
        $this->assertFalse($cd->_lock);
    }

    /**
     * Verify the expected behavior.
     */
    public function test_construct_with_array_defaults(): void
    {
        $cd = new CalDate([]);

        $this->assertSame(0, $cd->year);
        $this->assertSame(1, $cd->month);
        $this->assertSame(1, $cd->day);
        $this->assertSame(0, $cd->hour);
        $this->assertSame(0, $cd->minute);
        $this->assertSame(0, $cd->second);
    }

    /**
     * CalDate
     */
    public function test_construct_with_caldate(): void
    {
        $original = new CalDate(['year' => 2024, 'month' => 6, 'day' => 1]);
        $original->duration = 48;
        $original->substitute = true;
        $original->_filter = true;
        $original->_lock = true;

        $copy = new CalDate($original);

        $this->assertSame(2024, $copy->year);
        $this->assertSame(6, $copy->month);
        $this->assertSame(1, $copy->day);
        $this->assertSame(48, $copy->duration);
        $this->assertTrue($copy->substitute);
        $this->assertTrue($copy->_filter);
        $this->assertTrue($copy->_lock);
    }

    /**
     * null
     */
    public function test_construct_with_null(): void
    {
        $cd = new CalDate(null);

        $this->assertSame(0, $cd->year);
        $this->assertSame(1, $cd->month);
        $this->assertSame(1, $cd->day);
    }

    /**
     * Verifies the expected behavior.
     */
    public function test_construct_without_args(): void
    {
        $cd = new CalDate();

        $this->assertSame(0, $cd->year);
        $this->assertSame(1, $cd->month);
        $this->assertSame(1, $cd->day);
    }

    // =========================================================================
    // setOffset
    // =========================================================================

    /**
     * Date handling.
     *
     * Verifies the expected behavior.
     */
    public function test_setOffset_positive(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $result = $cd->setOffset(5);

        $this->assertSame($cd, $result); // fluent interface
        $this->assertSame(2024, $cd->year);
        $this->assertSame(1, $cd->month);
        $this->assertSame(6, $cd->day);
    }

    /**
     * Date handling.
     *
     * Verifies the expected behavior.
     */
    public function test_setOffset_negative(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $cd->setOffset(-2);

        $this->assertSame(2023, $cd->year);
        $this->assertSame(12, $cd->month);
        $this->assertSame(30, $cd->day);
    }

    /**
     * Verifies the expected behavior.
     */
    public function test_setOffset_zero(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 3, 'day' => 15]);
        $result = $cd->setOffset(0);

        $this->assertSame($cd, $result);
        $this->assertSame(2024, $cd->year);
        $this->assertSame(3, $cd->month);
        $this->assertSame(15, $cd->day);
    }

    /**
     * Verifies the expected behavior.
     *
     * Verifies the expected behavior.
     */
    public function test_setOffset_crosses_month_boundary(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 2, 'day' => 28]);
        $cd->setOffset(2);

        $this->assertSame(2024, $cd->year);
        $this->assertSame(3, $cd->month);
        $this->assertSame(1, $cd->day);
    }

    // =========================================================================
    // setTime
    // =========================================================================

    /**
     * setTime fluent interface
     */
    public function test_setTime(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $result = $cd->setTime(14, 30);

        $this->assertSame($cd, $result);
        $this->assertSame(14, $cd->hour);
        $this->assertSame(30, $cd->minute);
    }

    // =========================================================================
    // getDay
    // =========================================================================

    /**
     * Return the expected value.
     *
     * : https://www.timeanddate.com/calendar/monthly.html?year=2024&month=1
     */
    public function test_getDay_monday(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);

        $this->assertSame(1, $cd->getDay()); // Monday case.
    }

    /**
     * Return the expected value.
     *
     * : https://www.timeanddate.com/calendar/monthly.html?year=2024&month=12
     */
    public function test_getDay_wednesday(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 12, 'day' => 25]);

        $this->assertSame(3, $cd->getDay()); // Wednesday case.
    }

    /**
     * Return the expected value.
     *
     * : https://www.timeanddate.com/calendar/monthly.html?year=2024&month=3
     */
    public function test_getDay_sunday(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 3, 'day' => 3]);

        $this->assertSame(0, $cd->getDay()); // Sunday case.
    }

    // =========================================================================
    // toDate
    // =========================================================================

    /**
     * Return the expected value.
     */
    public function test_toDate_returns_utc(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 6, 'day' => 15, 'hour' => 12, 'minute' => 0, 'second' => 0]);
        $dt = $cd->toDate();

        $this->assertInstanceOf(\DateTimeImmutable::class, $dt);
        $this->assertSame('UTC', $dt->getTimezone()->getName());
        $this->assertSame('2024-06-15 12:00:00', $dt->format('Y-m-d H:i:s'));
    }

    // =========================================================================
    // toTimezone
    // =========================================================================

    /**
     * Return the expected value.
     */
    public function test_toTimezone_null_returns_utc(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $dt = $cd->toTimezone(null);

        $this->assertSame('UTC', $dt->getTimezone()->getName());
        $this->assertSame('2024-01-01', $dt->format('Y-m-d'));
    }

    /**
     * Convert the value.
     *
     * UTC 2024-01-01 00:00:00 -> JST 2024-01-01 09:00:00.
     */
    public function test_toTimezone_asia_tokyo(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $dt = $cd->toTimezone('Asia/Tokyo');

        $this->assertSame('Asia/Tokyo', $dt->getTimezone()->getName());
        $this->assertSame('09:00:00', $dt->format('H:i:s'));
        $this->assertSame('2024-01-01', $dt->format('Y-m-d'));
    }

    /**
     * Timezone handling.
     */
    public function test_toTimezone_offset_string(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $dt = $cd->toTimezone('+09:00');

        $this->assertSame('09:00:00', $dt->format('H:i:s'));
    }

    // =========================================================================
    // toEndDate
    // =========================================================================

    /**
     * Return the expected value.
     *
     * 2024-01-01 00:00:00 + 24h = 2024-01-02 00:00:00
     */
    public function test_toEndDate_default_duration(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $end = $cd->toEndDate();

        $this->assertInstanceOf(CalDate::class, $end);
        $this->assertSame(2024, $end->year);
        $this->assertSame(1, $end->month);
        $this->assertSame(2, $end->day);
    }

    /**
     * duration toEndDate()
     *
     * 2024-06-15 00:00:00 + 48h = 2024-06-17 00:00:00
     */
    public function test_toEndDate_custom_duration(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 6, 'day' => 15]);
        $cd->duration = 48;
        $end = $cd->toEndDate();

        $this->assertSame(2024, $end->year);
        $this->assertSame(6, $end->month);
        $this->assertSame(17, $end->day);
    }

    // =========================================================================
    // toString
    // =========================================================================

    /**
     * Return the expected value.
     */
    public function test_toString_format(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 3, 'day' => 5, 'hour' => 9, 'minute' => 7, 'second' => 3]);

        $this->assertSame('2024-03-05 09:07:03', $cd->toString());
    }

    /**
     * Zero-padding behavior.
     */
    public function test_toString_zero_padding(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);

        $this->assertSame('2024-01-01 00:00:00', $cd->toString());
    }

    // =========================================================================
    // isEqualDate
    // =========================================================================

    /**
     * Return the expected value.
     */
    public function test_isEqualDate_same_date(): void
    {
        $a = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $b = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $b->hour = 10; // Date handling.

        $this->assertTrue($a->isEqualDate($b));
    }

    /**
     * Return the expected value.
     */
    public function test_isEqualDate_different_day(): void
    {
        $a = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $b = new CalDate(['year' => 2024, 'month' => 1, 'day' => 2]);

        $this->assertFalse($a->isEqualDate($b));
    }

    /**
     * Return the expected value.
     */
    public function test_isEqualDate_different_month(): void
    {
        $a = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $b = new CalDate(['year' => 2024, 'month' => 2, 'day' => 1]);

        $this->assertFalse($a->isEqualDate($b));
    }

    /**
     * Return the expected value.
     */
    public function test_isEqualDate_different_year(): void
    {
        $a = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $b = new CalDate(['year' => 2023, 'month' => 1, 'day' => 1]);

        $this->assertFalse($a->isEqualDate($b));
    }
}
