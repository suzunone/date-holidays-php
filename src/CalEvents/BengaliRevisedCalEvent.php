<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays\CalEvents;

use DateTimeImmutable;
use DateTimeZone;
use Suzunone\DateHolidays\Internal\CalDate;
use Suzunone\DateHolidays\Internal\CalEvent;

/**
 * BengaliRevisedCalEvent calendar event.
 *
 * Date handling.
 * Date handling.
 *
 * Gregorian calendar handling.
 * Implementation note.
 *
 * @see https://github.com/commenthol/date-holidays-parser/blob/master/src/BengaliRevised.js
 * @see https://en.wikipedia.org/wiki/Bengali_calendars
 * @see https://github.com/commenthol/date-holidays
 * @see https://github.com/commenthol/date-holidays-parser
 * @category    DateTime
 * @package     DateHolidays
 * @subpackage  CalEvents
 * @author      Suzunone <suzunone.eleven@gmail.com>
 * @copyright   Suzunone
 * @license     ISC and CC-BY-3.0
 * @link        https://github.com/suzunone/date-holidays-php
 * @see         https://github.com/suzunone/date-holidays-php
 * @since       1.0.0
 */
class BengaliRevisedCalEvent extends CalEvent
{
    /**
     * Gregorian calendar handling.
     * Implementation note.
     * Gregorian calendar handling.
     *
     * @var array<int, array{int, int, int}>
     */
    private const MONTH_STARTS = [
        1 => [4,  14, 0],   // Boishakh: April 14.
        2 => [5,  15, 0],   // Joishtho: May 15.
        3 => [6,  15, 0],   // Asharh: June 15.
        4 => [7,  16, 0],   // Shrabon: July 16.
        5 => [8,  16, 0],   // Bhadro: August 16.
        6 => [9,  16, 0],   // Ashwin: September 16.
        7 => [10, 16, 0],   // Kartik: October 16.
        8 => [11, 15, 0],   // Agrahayan: November 15.
        9 => [12, 15, 0],   // Poush: December 15.
        10 => [1,  14, 1],   // Magh: January 14 of the next year.
        11 => [2,  13, 1],   // Falgun: February 13 of the next year.
        12 => [3,  15, 1],   // Chaitra: March 15 of the next year.
    ];

    /**
     * Date handling.
     *
     * @param int $year Target Gregorian year.
     * @return static
     * @throws \Exception
     */
    public function inYear(int $year): static
    {
        $opts = $this->opts;

        if (!is_array($opts)) {
            return $this;
        }

        $bm = (int) ($opts['month'] ?? 1);
        $bd = (int) ($opts['day'] ?? 1);

        [$gMonth, $gDay, $yearOffset] = self::MONTH_STARTS[$bm];

        // Gregorian calendar handling.
        // 912$year - yearOffset
        // Gregorian calendar handling.
        // : =2024 10(114,offset=1) -> 2024-1=2023
        // Gregorian calendar handling.
        // Date handling.

        $gregYear = $year - $yearOffset;

        // Date handling.
        $startDate = new DateTimeImmutable(
            sprintf('%04d-%02d-%02d', $gregYear + $yearOffset, $gMonth, $gDay),
            new DateTimeZone('UTC')
        );

        $gregDate = $startDate->modify('+' . ($bd - 1) . ' days');

        $d = (new CalDate([
            'year' => (int) $gregDate->format('Y'),
            'month' => (int) $gregDate->format('n'),
            'day' => (int) $gregDate->format('j'),
        ]))->setOffset($this->offset ?? 0);

        // Date handling.
        if ($d->year === $year) {
            $this->dates[] = $d;
        }

        return $this;
    }
}
