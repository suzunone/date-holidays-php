<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays\CalEvents;

use Suzunone\DateHolidays\Internal\CalDate;
use Suzunone\DateHolidays\Internal\CalEvent;

/**
 * JulianCalEvent calendar event.
 *
 * Date handling.
 * PHP ext-calendar juliantojd() / jdtogregorian()
 *
 * @see https://github.com/commenthol/date-holidays-parser/blob/master/src/Julian.js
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
class JulianCalEvent extends CalEvent
{
    /**
     * Date handling.
     *
     * opts year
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

        $optsYear = isset($opts['year']) ? (int) $opts['year'] : null;
        $optsMonth = isset($opts['month']) ? (int) $opts['month'] : 1;
        $optsDay = isset($opts['day']) ? (int) $opts['day'] : 1;

        if ($optsYear !== null && $optsYear !== $year) {
            return $this;
        }

        $greg = $this->julianToGregorian($year, $optsMonth, $optsDay);

        $d = (new CalDate($greg))->setOffset($this->offset ?? 0);
        $this->dates[] = $d;

        return $this;
    }

    /**
     * Gregorian calendar handling.
     *
     * Julian day handling.
     * Convert the value.
     *
     * @param int $year Target Gregorian year.
     * @param int $month Target month.
     * @param int $day Target day.
     * @return array{year: int, month: int, day: int}
     */
    private function julianToGregorian(int $year, int $month, int $day): array
    {
        $jd = juliantojd($month, $day, $year);
        $str = jdtogregorian($jd);

        [$gMonth, $gDay, $gYear] = array_map(intval(...), explode('/', $str));

        return [
            'year' => $gYear,
            'month' => $gMonth,
            'day' => $gDay,
        ];
    }
}
