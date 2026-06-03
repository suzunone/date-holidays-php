<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays\CalEvents;

use DateTimeImmutable;
use Suzunone\DateHolidays\Internal\CalDate;
use Suzunone\DateHolidays\Internal\CalEvent;

/**
 * EasterCalEvent calendar event.
 *
 * Gregorian calendar handling.
 *
 * @see https://github.com/commenthol/date-holidays-parser/blob/master/src/Easter.js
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
class EasterCalEvent extends CalEvent
{
    /**
     * 'easter' 'orthodox'
     */
    private string $type;

    /**
     * Constructor.
     *
     * @param array<string, mixed>|CalDate|null $opts
     * 'type' => 'easter'|'orthodox'
     */
    public function __construct(array|CalDate|null $opts = null)
    {
        parent::__construct($opts);
        // 'fn' 'orthodox' 'type' 'orthodox'
        $fn = is_array($opts) ? ($opts['fn'] ?? '') : '';
        $type = is_array($opts) ? ($opts['type'] ?? '') : '';
        $this->type = ($fn === 'orthodox' || $type === 'orthodox') ? 'orthodox' : 'easter';
    }

    /**
     * Date handling.
     *
     * @param int $year Target Gregorian year.
     * @return static
     * @throws \Exception
     */
    public function inYear(int $year): static
    {
        if ($this->type === 'orthodox') {
            $date = $this->computeOrthodoxEaster($year);
        } else {
            $date = $this->computeWesternEaster($year);
        }

        $d = (new CalDate($date))->setOffset($this->offset ?? 0);
        $this->dates[] = $d;

        return $this;
    }

    /**
     * Date handling.
     *
     * Fetch the expected value.
     * Return the expected value.
     *
     * @param int $year Target Gregorian year.
     * @return array{year: int, month: int, day: int}
     */
    private function computeWesternEaster(int $year): array
    {
        // Timezone handling.
        // Timezone handling.
        $days = easter_days($year);
        $dt = (new DateTimeImmutable("$year-03-21 UTC"))->modify("+$days days");

        return [
            'year' => (int) $dt->format('Y'),
            'month' => (int) $dt->format('n'),
            'day' => (int) $dt->format('j'),
        ];
    }

    /**
     * Date handling.
     *
     * Julian day handling.
     * Julian day handling.
     * Gregorian calendar handling.
     *
     * @param int $year Target Gregorian year.
     * @return array{year: int, month: int, day: int}
     */
    private function computeOrthodoxEaster(int $year): array
    {
        $a = $year % 4;
        $b = $year % 7;
        $c = $year % 19;
        $d = (19 * $c + 15) % 30;
        $e = (2 * $a + 4 * $b - $d + 34) % 7;

        $month = (int) (($d + $e + 114) / 31);
        $day = (($d + $e + 114) % 31) + 1;

        // Date handling.
        // Date handling.
        // Convert the value.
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
