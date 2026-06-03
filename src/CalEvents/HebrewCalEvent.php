<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays\CalEvents;

use DateTimeZone;
use Exception;
use Suzunone\DateHolidays\Internal\CalDate;
use Suzunone\DateHolidays\Internal\CalEvent;
use Suzunone\DateHolidays\Internal\HebrewCalendar;

/**
 * HebrewCalEvent calendar event.
 *
 * Date handling.
 * Implementation note.
 *
 * @see https://github.com/commenthol/date-holidays-parser/blob/master/src/Hebrew.js
 * @see https://github.com/commenthol/date-holidays-parser/blob/master/src/CalEventMap.js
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
class HebrewCalEvent extends CalEvent
{
    /**
     * Calendar lookup table.
     *
     * @var array<int, list<array<int>|null>>
     */
    private array $calendar;

    /**
     * Constructor.
     *
     * @param array<string, mixed>|CalDate|null $opts
     */
    public function __construct(array|CalDate|null $opts = null)
    {
        parent::__construct($opts);
        $this->calendar = HebrewCalendar::getCalendar();
    }

    /**
     * Date handling.
     *
     * Calendar lookup table.
     * Date handling.
     * Implementation note.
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

        // Calendar lookup table.
        if (!isset($this->calendar[$year - 1], $this->calendar[$year], $this->calendar[$year + 1])) {
            return $this;
        }

        $month = (int) ($opts['month'] ?? 1);
        $day = (int) ($opts['day'] ?? 1);

        for ($y = $year - 1; $y <= $year + 1; $y++) {
            $firstDays = $this->calendar[$y][$month - 1] ?? null;

            if ($firstDays === null || count($firstDays) === 0) {
                continue;
            }

            // firstDays [gMonth(0-indexed), gDay, hebrewYearOffset, ...]
            $firstDaysCount = count($firstDays);
            for ($i = 0; $i < $firstDaysCount; $i += 3) {
                if (isset($opts['year'])) {
                    $hebrewYear = HebrewCalendar::BASE_YEAR + ($firstDays[$i + 2] ?? 0);
                    if ((int) $opts['year'] !== $hebrewYear) {
                        continue;
                    }
                }

                $gMonth = ($firstDays[$i] ?? 0) + 1; // 0-indexed -> 1-indexed.
                $gDay = $firstDays[$i + 1] ?? 1;

                $d = (new CalDate([
                    'year' => $y,
                    'month' => $gMonth,
                    'day' => $gDay,
                ]))->setOffset($day - 1);

                if ($d->year === $year) {
                    $this->dates[] = $d;
                }
            }
        }

        return $this;
    }

    /**
     * Holiday behavior.
     *
     * UTC-6
     * Return the expected value.
     *
     * @see https://github.com/commenthol/date-holidays-parser/blob/master/src/Hebrew.js
     * @param string|null $timezone Timezone.
     * @return array
     * @throws \Exception
     */
    public function get(?string $timezone): array
    {
        $result = [];

        foreach ($this->dates as $date) {
            if ($date->_filter) {
                continue;
            }

            $calDate = new CalDate($date);
            $startDt = $calDate->toDate()->modify('-6 hours');

            if ($timezone) {
                try {
                    $tz = new DateTimeZone($timezone);
                    $startDt = $startDt->setTimezone($tz);
                } catch (Exception) {
                    // ignore invalid timezone
                }
            }

            $endCalDate = $calDate->toEndDate();
            $endDt = $endCalDate->toDate()->modify('-6 hours');
            if ($timezone) {
                try {
                    $tz = new DateTimeZone($timezone);
                    $endDt = $endDt->setTimezone($tz);
                } catch (Exception) {
                    // ignore invalid timezone
                }
            }

            $o = [
                'date' => $calDate->toString() . ' -0600',
                'start' => $startDt,
                'end' => $endDt,
            ];

            if ($this->substitute || $date->substitute) {
                $o['substitute'] = true;
            }

            $result[] = $o;
        }

        return $result;
    }
}
