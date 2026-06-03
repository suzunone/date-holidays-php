<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\CalEvents;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Internal\CalEvent;
use Suzunone\DateHolidays\CalEvents\EasterCalEvent;

/**
 * EasterCalEventTest tests.
 *
 * Verifies the expected behavior.
 * - : https://www.timeanddate.com/holidays/us/easter-sunday
 *   2023-04-09, 2024-03-31, 2025-04-20
 * - : https://www.timeanddate.com/holidays/russia/orthodox-easter
 *   2023-04-16, 2024-05-05, 2025-04-20
 */
#[CoversClass(EasterCalEvent::class)]
#[CoversClass(CalEvent::class)]
class EasterCalEventTest extends TestCase
{
    // =========================================================================
    // Verifies the expected behavior.
    // =========================================================================

    /**
     * fn='easter'
     */
    public function test_construct_easter_type(): void
    {
        $event = new EasterCalEvent(['fn' => 'easter', 'month' => 0, 'day' => 0]);

        $this->assertInstanceOf(EasterCalEvent::class, $event);
    }

    /**
     * fn='orthodox'
     */
    public function test_construct_orthodox_type(): void
    {
        $event = new EasterCalEvent(['fn' => 'orthodox', 'month' => 0, 'day' => 0]);

        $this->assertInstanceOf(EasterCalEvent::class, $event);
    }

    /**
     * opts : easter
     */
    public function test_construct_no_opts(): void
    {
        $event = new EasterCalEvent(null);

        $this->assertInstanceOf(EasterCalEvent::class, $event);
    }

    // =========================================================================
    // Verifies the expected behavior.
    // =========================================================================

    /**
     * Date handling.
     *
     * : https://www.timeanddate.com/holidays/us/easter-sunday
     *
     * @return array<string, array{int, int, int, int}>
     */
    public static function provideWesternEaster(): array
    {
        return [
            '2023年イースター (4月9日)' => [2023, 4, 9,  0],
            '2024年イースター (3月31日)' => [2024, 3, 31, 0],
            '2025年イースター (4月20日)' => [2025, 4, 20, 0],
        ];
    }

    /**
     * Date handling.
     *
     * @param int $year Target Gregorian year.
     * @param int $month Target month.
     * @param int $day Target day.
     * @param int $offset Value.
     */
    #[DataProvider('provideWesternEaster')]
    public function test_western_easter(int $year, int $month, int $day, int $offset): void
    {
        $event = new EasterCalEvent(['fn' => 'easter']);
        $event->inYear($year);

        $this->assertCount(1, $event->dates);
        $this->assertSame($year, $event->dates[0]->year);
        $this->assertSame($month, $event->dates[0]->month);
        $this->assertSame($day, $event->dates[0]->day);
    }

    /**
     * offset : Good Friday = Easter - 2
     *
     * : Good Friday 2024 = 2024-03-29 331 - 2
     */
    public function test_western_easter_with_offset_good_friday(): void
    {
        $event = new EasterCalEvent(['fn' => 'easter', 'offset' => -2]);
        $event->inYear(2024);

        $this->assertSame(2024, $event->dates[0]->year);
        $this->assertSame(3, $event->dates[0]->month);
        $this->assertSame(29, $event->dates[0]->day);
    }

    /**
     * Date handling.
     */
    public function test_inYear_accumulates_dates(): void
    {
        $event = new EasterCalEvent(['fn' => 'easter']);
        $event->inYear(2023)->inYear(2024)->inYear(2025);

        $this->assertCount(3, $event->dates);
    }

    // =========================================================================
    // Verifies the expected behavior.
    // =========================================================================

    /**
     * Calculate the expected value.
     *
     * : PHP juliantojd()/jdtogregorian()
     * Calculate the expected value.
     * Date handling.
     */
    public function test_orthodox_easter_computes_date(): void
    {
        $event = new EasterCalEvent(['fn' => 'orthodox']);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        $this->assertSame(2024, $event->dates[0]->year);
        // Verifies the expected behavior.
        $this->assertGreaterThanOrEqual(3, $event->dates[0]->month);
        $this->assertLessThanOrEqual(5, $event->dates[0]->month);
    }

    /**
     * Verifies the expected behavior.
     */
    public function test_orthodox_easter_multiple_years(): void
    {
        $event = new EasterCalEvent(['fn' => 'orthodox']);
        $event->inYear(2023)->inYear(2024)->inYear(2025);

        $this->assertCount(3, $event->dates);
    }
}
