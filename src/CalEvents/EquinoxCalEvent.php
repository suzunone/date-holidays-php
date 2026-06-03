<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays\CalEvents;

use DateTimeImmutable;
use DateTimeZone;
use Exception;
use Suzunone\DateHolidays\Internal\CalDate;
use Suzunone\DateHolidays\Internal\CalEvent;

/**
 * EquinoxCalEvent calendar event.
 *
 * Jean MeeusAstronomical Algorithms2
 * Calculate the expected value.
 *
 * @see https://github.com/commenthol/date-holidays-parser/blob/master/src/Equinox.js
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
class EquinoxCalEvent extends CalEvent
{
    /**
     * 'march'|'june'|'september'|'december'
     */
    private string $season;

    /**
     * Timezone handling.
     */
    private string $timezone;

    /**
     * Constructor.
     *
     * @param array<string, mixed>|CalDate|null $opts
     *   'season'   => 'march'|'june'|'september'|'december'
     * Timezone handling.
     */
    public function __construct(array|CalDate|null $opts = null)
    {
        parent::__construct($opts);
        $this->season = (is_array($opts) && isset($opts['season'])) ? (string) $opts['season'] : 'march';
        $this->timezone = (is_array($opts) && isset($opts['timezone'])) ? (string) $opts['timezone'] : 'GMT';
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
        $jde = $this->computeJDE($year, $this->season);

        $utcDate = $this->jdeToDatetime($jde);

        try {
            $tzObj = new DateTimeZone($this->timezone);
        } catch (Exception) {
            $tzObj = new DateTimeZone('UTC');
        }

        $localDate = $utcDate->setTimezone($tzObj);

        $d = (new CalDate([
            'year' => (int) $localDate->format('Y'),
            'month' => (int) $localDate->format('n'),
            'day' => (int) $localDate->format('j'),
        ]))->setOffset($this->offset ?? 0);

        $this->dates[] = $d;

        return $this;
    }

    /**
     * Julian day handling.
     *
     * MeeusAstronomical Algorithms2 27Table 27.a
     * Calculate the expected value.
     *
     * @param int $year Target Gregorian year.
     * @param string $season 'march'|'june'|'september'|'december'
     * @return float Result value.
     */
    private function computeJDE(int $year, string $season): float
    {
        $Y = ($year - 2000) / 1000.0;

        $jde0 = match ($season) {
            'march' => 2451623.80984 + 365242.37404 * $Y + 0.05169 * $Y ** 2 - 0.00411 * $Y ** 3 - 0.00057 * $Y ** 4,
            'june' => 2451716.56767 + 365241.62603 * $Y + 0.00325 * $Y ** 2 + 0.58333 * $Y ** 3 - 0.01250 * $Y ** 4,
            'september' => 2451810.21715 + 365242.01767 * $Y - 0.11575 * $Y ** 2 + 0.00337 * $Y ** 3 + 0.00078 * $Y ** 4,
            'december' => 2451900.05952 + 365242.74049 * $Y - 0.06223 * $Y ** 2 - 0.00823 * $Y ** 3 + 0.00032 * $Y ** 4,
            default => 2451623.80984 + 365242.37404 * $Y,
        };

        // Meeus 27Table 27.c
        $T = ($jde0 - 2451545.0) / 36525.0;
        $W = 35999.373 * $T - 2.47;
        $dLambda = 1.0 + 0.0334 * cos(deg2rad($W)) + 0.0007 * cos(deg2rad(2.0 * $W));

        // Meeus Table 27.c 24
        $S = $this->periodicTerms($T);

        return $jde0 + (0.00001 * $S) / $dLambda;
    }

    /**
     * Calculate the expected value.
     *
     * @param float $T Julian centuries from J2000.0.
     * @return float Result value.
     */
    private function periodicTerms(float $T): float
    {
        $data = [
            [485, 324.96,   1934.136],
            [203, 337.23,  32964.467],
            [199, 342.08,     20.186],
            [182,  27.85, 445267.112],
            [156,  73.14,  45036.886],
            [136, 171.52,  22518.443],
            [77, 222.54,  65928.934],
            [74, 296.72,   3034.906],
            [70, 243.58,   9037.513],
            [58, 119.81,  33718.147],
            [52, 297.17,    150.678],
            [50,  21.02,   2281.226],
            [45, 247.54,  29929.562],
            [44, 325.15,  31555.956],
            [29,  60.93,   4443.417],
            [18, 155.12,  67555.328],
            [17, 288.79,   4562.452],
            [16, 198.04,  62894.029],
            [14, 199.76,  31557.381],
            [12,  95.39,  14577.848],
            [10, 287.11,  31555.956],
            [10, 320.81,  34777.259],
            [6, 227.73,   1222.114],
            [5,  15.45,  16859.074],
        ];

        $sum = 0.0;
        foreach ($data as [$a, $b, $c]) {
            $sum += $a * cos(deg2rad($b + $c * $T));
        }

        return $sum;
    }

    /**
     * Julian day handling.
     *
     * Julian day handling.
     * Calculate the expected value.
     *
     * @param float $jde Julian Ephemeris Day.
     * @return \DateTimeImmutable Result value.
     * @throws \Exception
     */
    private function jdeToDatetime(float $jde): DateTimeImmutable
    {
        // Julian day handling.
        $jd = $jde + 0.5;
        $z = (int) $jd;
        $f = $jd - $z;

        if ($z < 2299161) {
            $a = $z;
        } else {
            $alpha = (int) (($z - 1867216.25) / 36524.25);
            $a = $z + 1 + $alpha - (int) ($alpha / 4);
        }

        $b = $a + 1524;
        $c = (int) (($b - 122.1) / 365.25);
        $d = (int) (365.25 * $c);
        $e = (int) (($b - $d) / 30.6001);

        $day = $b - $d - (int) (30.6001 * $e);
        $month = $e < 14 ? $e - 1 : $e - 13;
        $year = $month > 2 ? $c - 4716 : $c - 4715;

        $hourFrac = $f * 24.0;
        $hour = (int) $hourFrac;
        $minuteFrac = ($hourFrac - $hour) * 60.0;
        $minute = (int) $minuteFrac;
        $second = (int) (($minuteFrac - $minute) * 60.0);

        $dateStr = sprintf('%04d-%02d-%02d %02d:%02d:%02d', $year, $month, $day, $hour, $minute, $second);

        return new DateTimeImmutable($dateStr, new DateTimeZone('UTC'));
    }
}
