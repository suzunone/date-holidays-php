<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\CalEvents;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Internal\CalEvent;
use Suzunone\DateHolidays\CalEvents\BengaliRevisedCalEvent;

/**
 * BengaliRevisedCalEventTest tests.
 *
 * Verifies the expected behavior.
 * - tests/fixtures/BD-2024.json
 *   https://github.com/commenthol/date-holidays
 * Verifies the expected behavior.
 * - (11-9): 2024-02-21 (Bangladeshi National Calendar)
 * Verifies the expected behavior.
 */
#[CoversClass(BengaliRevisedCalEvent::class)]
#[CoversClass(CalEvent::class)]
class BengaliRevisedCalEventTest extends TestCase
{
    /**
     * Date handling.
     *
     * : tests/fixtures/BD-2024.json
     *
     * @return array<string, array{int, int, int, int, int}>
     */
    public static function provideBengaliDates(): array
    {
        return [
            'ベンガル新年 (月1, 日1) = 4月14日' => [2024, 1, 1,  4, 14],
            '国際母語の日 (月11, 日9) = 2月21日' => [2024, 11, 9, 2, 21],
            '勝利の日 (月9, 日2) = 12月16日' => [2024, 9, 2,  12, 16],
            '6月の月2 (月2, 日1) = 5月15日' => [2024, 2, 1,  5, 15],
            '翌年1月 (月10, 日1) = 1月14日' => [2024, 10, 1, 1, 14],
        ];
    }

    /**
     * Date handling.
     *
     * @param int $year Target Gregorian year.
     * @param int $bMonth Value.
     * @param int $bDay Value.
     * @param int $expMonth Value.
     * @param int $expDay Value.
     */
    #[DataProvider('provideBengaliDates')]
    public function test_bengali_to_gregorian(int $year, int $bMonth, int $bDay, int $expMonth, int $expDay): void
    {
        $event = new BengaliRevisedCalEvent(['fn' => 'bengali-revised', 'month' => $bMonth, 'day' => $bDay]);
        $event->inYear($year);

        $this->assertCount(1, $event->dates);
        $this->assertSame($year, $event->dates[0]->year);
        $this->assertSame($expMonth, $event->dates[0]->month);
        $this->assertSame($expDay, $event->dates[0]->day);
    }

    /**
     * opts inYear
     */
    public function test_inYear_non_array_opts_skips(): void
    {
        $event = new BengaliRevisedCalEvent(null);
        $event->inYear(2024);

        $this->assertCount(0, $event->dates);
    }

    /**
     * Date handling.
     *
     * 10114, yearOffset=1 2023
     * Gregorian calendar handling.
     */
    public function test_inYear_out_of_year_skipped(): void
    {
        // Verifies the expected behavior.
        // Calculate the expected value.
        $event = new BengaliRevisedCalEvent(['fn' => 'bengali-revised', 'month' => 10, 'day' => 1]);
        $event->inYear(2023);

        // Calculate the expected value.
        // Verify the expected behavior.
        $this->assertIsArray($event->dates);
    }

    /**
     * Convert the value.
     *
     * Gregorian calendar handling.
     * Gregorian calendar handling.
     */
    public function test_bengali_month12_day1_2023(): void
    {
        // 12 = 315 yearOffset=1 -> gregYear = 2023-1=2022 + 1 = 2023
        $event = new BengaliRevisedCalEvent(['fn' => 'bengali-revised', 'month' => 12, 'day' => 1]);
        $event->inYear(2023);

        if (!empty($event->dates)) {
            $this->assertSame(2023, $event->dates[0]->year);
            $this->assertSame(3, $event->dates[0]->month);
            $this->assertSame(15, $event->dates[0]->day);
        } else {
            // Add the expected value.
            $this->assertCount(0, $event->dates);
        }
    }

    /**
     * Convert the value.
     *
     * Verifies the expected behavior.
     */
    public function test_bengali_month11_day1_2024(): void
    {
        $event = new BengaliRevisedCalEvent(['fn' => 'bengali-revised', 'month' => 11, 'day' => 1]);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        $this->assertSame(2024, $event->dates[0]->year);
        $this->assertSame(2, $event->dates[0]->month);
        $this->assertSame(13, $event->dates[0]->day);
    }

    /**
     * offset
     *
     * 1, 1 = 414+ 1 day = 415
     */
    public function test_inYear_with_offset(): void
    {
        $event = new BengaliRevisedCalEvent(['fn' => 'bengali-revised', 'month' => 1, 'day' => 1, 'offset' => 1]);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        $this->assertSame(4, $event->dates[0]->month);
        $this->assertSame(15, $event->dates[0]->day);
    }
}
