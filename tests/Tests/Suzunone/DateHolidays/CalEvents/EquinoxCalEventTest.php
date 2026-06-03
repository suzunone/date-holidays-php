<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\CalEvents;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Internal\CalEvent;
use Suzunone\DateHolidays\CalEvents\EquinoxCalEvent;
use Tests\Suzunone\DateHolidays\InvokeTrait;

/**
 * EquinoxCalEventTest tests.
 *
 * Verifies the expected behavior.
 * - https://www.timeanddate.com/calendar/seasons.html
 * Verifies the expected behavior.
 * Verifies the expected behavior.
 * Verifies the expected behavior.
 * Verifies the expected behavior.
 */
#[CoversClass(EquinoxCalEvent::class)]
#[CoversClass(CalEvent::class)]
class EquinoxCalEventTest extends TestCase
{
    use InvokeTrait;

    /**
     * Gregorian calendar handling.
     *
     * : https://www.timeanddate.com/calendar/seasons.html
     *
     * @return array<string, array{string, int, int, int}>
     */
    public static function provideEquinoxDates(): array
    {
        return [
            '2024年 春分 (march)' => ['march',     2024, 3, 20],
            '2024年 夏至 (june)' => ['june',      2024, 6, 20],
            '2024年 秋分 (september)' => ['september', 2024, 9, 22],
            '2024年 冬至 (december)' => ['december',  2024, 12, 21],
        ];
    }

    /**
     * Date handling.
     *
     * @param string $season Value.
     * @param int $year Target Gregorian year.
     * @param int $expMonth Value.
     * @param int $expDay Value.
     */
    #[DataProvider('provideEquinoxDates')]
    public function test_equinox_date(string $season, int $year, int $expMonth, int $expDay): void
    {
        $event = new EquinoxCalEvent(['fn' => 'equinox', 'season' => $season]);
        $event->inYear($year);

        $this->assertCount(1, $event->dates);
        $date = $event->dates[0];
        $this->assertSame($year, $date->year);
        $this->assertSame($expMonth, $date->month);
        // Calculate the expected value.
        $this->assertEqualsWithDelta($expDay, $date->day, 1);
    }

    /**
     * season=march, timezone=GMT
     */
    public function test_construct_defaults(): void
    {
        $event = new EquinoxCalEvent(null);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        $this->assertSame(3, $event->dates[0]->month); // march = 3
    }

    /**
     * Timezone handling.
     *
     * 2024UTC 2024-03-20 03:06 Asia/TokyoJST 2024-03-20 12:06
     */
    public function test_inYear_with_timezone(): void
    {
        $event = new EquinoxCalEvent(['fn' => 'equinox', 'season' => 'march', 'timezone' => 'Asia/Tokyo']);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        $this->assertSame(3, $event->dates[0]->month);
    }

    /**
     * Timezone handling.
     */
    public function test_inYear_with_invalid_timezone_fallback(): void
    {
        $event = new EquinoxCalEvent(['fn' => 'equinox', 'season' => 'march', 'timezone' => 'Invalid/TZ']);
        $event->inYear(2024);

        // Date handling.
        $this->assertCount(1, $event->dates);
    }

    /**
     * offset
     *
     * 2024-03-20 + 1 day = 2024-03-21
     */
    public function test_inYear_with_offset(): void
    {
        $event = new EquinoxCalEvent(['fn' => 'equinox', 'season' => 'march', 'offset' => 1]);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        $this->assertSame(3, $event->dates[0]->month);
        // Verifies the expected behavior.
        $this->assertEqualsWithDelta(21, $event->dates[0]->day, 1);
    }

    /**
     * Fallback behavior.
     */
    public function test_inYear_unknown_season_fallback(): void
    {
        $event = new EquinoxCalEvent(['fn' => 'equinox', 'season' => 'unknown_season']);
        $event->inYear(2024);

        // Date handling.
        $this->assertCount(1, $event->dates);
    }

    /**
     * Julian day handling.
     *
     * Gregorian calendar handling.
     */
    public function test_jdeToDatetime_julian_calendar_path(): void
    {
        $event = new EquinoxCalEvent(['fn' => 'equinox', 'season' => 'march']);
        // Julian day handling.
        $result = $this->invokeExecuteMethod($event, 'jdeToDatetime', [2299000.0]);

        $this->assertInstanceOf(\DateTimeImmutable::class, $result);
    }
}
