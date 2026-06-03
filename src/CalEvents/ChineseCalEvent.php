<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays\CalEvents;

use Suzunone\DateHolidays\Internal\CalDate;
use Suzunone\DateHolidays\Internal\CalEvent;

/**
 * ChineseCalEvent calendar event.
 *
 * Jean MeeusAstronomical Algorithms
 * Date handling.
 *
 * opts 'fn' 'chinese'|'korean'|'vietnamese'
 * Implementation note.
 *
 * @see https://github.com/commenthol/date-holidays-parser/blob/master/src/Chinese.js
 * @see https://github.com/commenthol/date-chinese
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
class ChineseCalEvent extends CalEvent
{
    /**
     * Timezone handling.
     * - chinese: UTC+8 (8/24 days)
     * - korean:  UTC+9 (9/24 days)
     * - vietnamese: UTC+7 (7/24 days)
     */
    private float $tzOffsetDays;

    /**
     * Constructor.
     *
     * @param array<string, mixed>|CalDate|null $opts
     *   'fn' => 'chinese'|'korean'|'vietnamese'
     */
    public function __construct(array|CalDate|null $opts = null)
    {
        parent::__construct($opts);
        $fn = (is_array($opts) && isset($opts['fn'])) ? (string) $opts['fn'] : 'chinese';
        $this->tzOffsetDays = match ($fn) {
            'korean' => 9.0 / 24.0,
            'vietnamese' => 7.0 / 24.0,
            default => 8.0 / 24.0,  // chinese (UTC+8)
        };
    }

    /**
     * Date handling.
     *
     * Date handling.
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

        if (isset($opts['solarterm'])) {
            return $this->inYearBySolarTerm($year, $opts);
        }

        return $this->inYearByLunarDate($year, $opts);
    }

    /**
     * Date handling.
     *
     * @param int $year Target Gregorian year.
     * @param array<string, mixed> $opts
     * @return static
     * @throws \Exception
     */
    private function inYearBySolarTerm(int $year, array $opts): static
    {
        $solarterm = (int) $opts['solarterm'];
        $dayOffset = isset($opts['day']) ? (int) $opts['day'] - 1 : 0;

        // Solar longitude calculation.
        // solarterm=0 -> Dahan (300 deg), solarterm=5 -> Qingming (15 deg).
        // : longitude = (300 + solarterm * 15) % 360
        $longitude = (float) (((300 + $solarterm * 15) % 360 + 360) % 360);

        // Date handling.
        $tzOffsetDays = $this->tzOffsetDays;
        $jde = $this->sunReachesLongitude($year, $longitude);
        $greg = $this->jdeToGregorian($jde + $tzOffsetDays);

        $d = (new CalDate([
            'year' => $greg['year'],
            'month' => $greg['month'],
            'day' => $greg['day'],
        ]))->setOffset($dayOffset);

        $this->dates[] = $d;

        return $this;
    }

    /**
     * Date handling.
     *
     * @param int $year Target Gregorian year.
     * @param array<string, mixed> $opts
     * @return static
     */
    private function inYearByLunarDate(int $year, array $opts): static
    {
        $month = (int) ($opts['month'] ?? 1);
        $leapMonth = (bool) ($opts['leapMonth'] ?? false);
        $day = (int) ($opts['day'] ?? 1);

        // Gregorian calendar handling.
        $chineseNewYearJde = $this->chineseNewYear($year);

        // New moon calculation.
        $monthJde = $this->chineseMonthStart($chineseNewYearJde, $month, $leapMonth);

        // dayJDE
        $targetJde = $monthJde + $day - 1;

        // Date handling.
        $tzOffsetDays = $this->tzOffsetDays;
        $greg = $this->jdeToGregorian($targetJde + $tzOffsetDays);

        // Gregorian calendar handling.
        if ($greg['year'] !== $year) {
            // Implementation note.
            $chineseNewYearJde = $this->chineseNewYear($year - 1);
            $monthJde = $this->chineseMonthStart($chineseNewYearJde, $month, $leapMonth);
            $targetJde = $monthJde + $day - 1;
            $greg = $this->jdeToGregorian($targetJde + $tzOffsetDays);
        }

        if ($greg['year'] === $year || abs($greg['year'] - $year) <= 1) {
            $d = new CalDate([
                'year' => $greg['year'],
                'month' => $greg['month'],
                'day' => $greg['day'],
            ]);
            $this->dates[] = $d;
        }

        return $this;
    }

    /**
     * Gregorian calendar handling.
     *
     * Rule behavior.
     * New moon calculation.
     *
     * Return the expected value.
     * Gregorian calendar handling.
     *
     * @param int $year Target Gregorian year.
     * @return float JDE in UTC.
     */
    private function chineseNewYear(int $year): float
    {
        // New moon calculation.
        $rainWaterJde = $this->sunReachesLongitude($year - 1, 330.0);

        $k = $this->newMoonK($rainWaterJde);
        $jde = $this->newMoonJde($k);

        // New moon calculation.
        if ($jde > $rainWaterJde) {
            $k--;
            $jde = $this->newMoonJde($k);
        }

        return $jde;
    }

    /**
     * Return the expected value.
     *
     * Rule behavior.
     * Solar longitude calculation.
     * Leap-month or leap-year handling.
     * Return the expected value.
     *
     * @param float $newYearJde Chinese New Year JDE.
     * @param int $month Target month.
     * @param bool $leapMonth Whether this is a leap month.
     * @return float Result value.
     */
    private function chineseMonthStart(float $newYearJde, int $month, bool $leapMonth): float
    {
        $k0 = $this->newMoonK($newYearJde);

        $regularMonthCount = 0;  // Implementation note.

        for ($moonIndex = 0; $moonIndex <= 15; $moonIndex++) {
            $currentMoonJde = $this->newMoonJde($k0 + $moonIndex);
            $nextMoonJde = $this->newMoonJde($k0 + $moonIndex + 1);

            $hasZhongqi = $this->hasZhongqi($currentMoonJde, $nextMoonJde);

            if ($hasZhongqi) {
                $regularMonthCount++;
                if ($regularMonthCount === $month && !$leapMonth) {
                    return $currentMoonJde;
                }
            } elseif ($leapMonth && $regularMonthCount === $month) {
                // Leap-month or leap-year handling.
                return $currentMoonJde;
            }
        }

        // Fallback behavior.
        return $this->newMoonJde($k0 + $month - 1);
    }

    /**
     * JDE[startJde, endJde)
     *
     * UTC+80
     * Date handling.
     * New moon calculation.
     * New moon calculation.
     *
     * @param float $startJde Month start JDE.
     * @param float $endJde Next new moon JDE.
     * @return bool Result value.
     */
    private function hasZhongqi(float $startJde, float $endJde): bool
    {
        $tzOff = $this->tzOffsetDays;

        // Date handling.
        // 0UTC = gregoriantojd(month, day, year) - 0.5 - tzOff
        $startDate = $this->jdeToGregorian($startJde + $tzOff);
        $endDate = $this->jdeToGregorian($endJde + $tzOff);
        $startMidnight = $this->g2jd($startDate['year'], $startDate['month'], $startDate['day']) - 0.5 - $tzOff;
        $endMidnight = $this->g2jd($endDate['year'], $endDate['month'], $endDate['day']) - 0.5 - $tzOff;

        // Gregorian calendar handling.
        $midJde = ($startMidnight + $endMidnight) / 2.0;
        $approxYear = 2000 + ($midJde - 2451545.0) / 365.25;
        $year = (int) $approxYear;

        // Solar longitude calculation.
        for ($lon = 0; $lon < 360; $lon += 30) {
            foreach ([$year - 1, $year, $year + 1] as $y) {
                $jde = $this->sunReachesLongitude($y, (float) $lon);
                if ($jde >= $startMidnight && $jde < $endMidnight) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Solar longitude calculation.
     *
     * MeeusAstronomical Algorithms27
     *
     * @param int $year Target Gregorian year.
     * @param float $longitude Solar longitude in degrees.
     * @return float JDE
     */
    private function sunReachesLongitude(int $year, float $longitude): float
    {
        // Solar longitude calculation.
        // Meeus Table 27.a 10003000
        $Y = ($year - 2000.0) / 1000.0;
        // Solar longitude calculation.
        if ($longitude < 90.0) {
            // Implementation note.
            $baseJde = 2451623.80984 + 365242.37404 * $Y + 0.05169 * $Y * $Y - 0.00411 * $Y * $Y * $Y;
            $deltaLon = $longitude;
        } elseif ($longitude < 180.0) {
            // Implementation note.
            $baseJde = 2451716.56767 + 365241.62603 * $Y + 0.00325 * $Y * $Y + 0.58333 * $Y * $Y * $Y;
            $deltaLon = $longitude - 90.0;
        } elseif ($longitude < 270.0) {
            // Implementation note.
            $baseJde = 2451810.21715 + 365242.01767 * $Y - 0.11575 * $Y * $Y + 0.00337 * $Y * $Y * $Y;
            $deltaLon = $longitude - 180.0;
        } else {
            // Implementation note.
            $baseJde = 2451900.05952 + 365242.74049 * $Y - 0.06223 * $Y * $Y - 0.00823 * $Y * $Y * $Y;
            $deltaLon = $longitude - 270.0;
        }
        $approxJde = $baseJde + ($deltaLon / 360.0) * 365.25;

        // Newton-Raphson
        for ($i = 0; $i < 50; $i++) {
            $sunLon = $this->sunLongitude($approxJde);
            $diff = $longitude - $sunLon;

            // Implementation note.
            if ($diff > 180.0) {
                $diff -= 360.0;
            } elseif ($diff < -180.0) {
                $diff += 360.0;
            }

            if (abs($diff) < 0.000001) {
                break;
            }
            // Implementation note.
            $approxJde += $diff / 360.0 * 365.25;
        }

        return $approxJde;
    }

    /**
     * Solar longitude calculation.
     *
     * JapaneseDate\Components\Vsop87Astronomy apparentSolarLongitude / earthHeliocentricLongitude
     * Solar longitude calculation.
     * Solar longitude calculation.
     *
     * @param float $jde Julian Ephemeris Day.
     * @return float Result value.
     */
    private function sunLongitude(float $jde): float
    {
        $J2000 = 2451545.0;
        $t = ($jde - $J2000) / 365250.0;

        // Solar longitude calculation.
        $L0terms = [
            [175347046.0, 0.0, 0.0],
            [3341656.0, 4.6692568, 6283.07585],
            [34894.0, 4.6261, 12566.1517],
            [3497.0, 2.7441, 5753.3849],
            [3418.0, 2.8289, 3.5231],
            [3136.0, 3.6277, 77713.7715],
            [2676.0, 4.4181, 7860.4194],
            [2343.0, 6.1352, 3930.2097],
            [1324.0, 0.7425, 11506.7698],
            [1273.0, 2.0371, 529.691],
            [1199.0, 1.1096, 1577.3435],
            [990.0, 5.233, 5884.927],
            [902.0, 2.045, 26.298],
            [857.0, 3.508, 398.149],
            [780.0, 1.179, 5223.694],
            [753.0, 2.533, 5507.553],
            [505.0, 4.583, 18849.228],
            [492.0, 4.205, 775.523],
            [357.0, 2.92, 0.067],
            [317.0, 5.849, 11790.629],
            [284.0, 1.899, 796.298],
            [271.0, 0.315, 10977.079],
            [243.0, 0.345, 5486.778],
            [206.0, 4.806, 2544.314],
            [205.0, 1.869, 5573.143],
            [202.0, 2.458, 6069.777],
            [156.0, 0.833, 213.299],
            [132.0, 3.411, 2942.463],
            [126.0, 1.083, 20.775],
            [115.0, 0.645, 0.98],
            [103.0, 0.636, 4694.003],
            [102.0, 0.976, 15720.839],
            [102.0, 4.267, 7.114],
            [99.0, 6.21, 2146.17],
            [98.0, 0.68, 155.42],
            [86.0, 5.98, 161000.69],
            [85.0, 1.3, 6275.96],
            [85.0, 3.67, 71430.7],
            [80.0, 1.81, 17260.15],
            [79.0, 3.04, 12036.46],
            [75.0, 1.76, 5088.63],
            [74.0, 3.5, 3154.69],
            [74.0, 4.68, 801.82],
            [70.0, 0.83, 9437.76],
            [62.0, 3.98, 8827.39],
            [61.0, 1.82, 7084.9],
            [57.0, 2.78, 6286.6],
            [56.0, 4.39, 14143.5],
            [56.0, 3.47, 6279.55],
            [52.0, 0.19, 12139.55],
            [52.0, 1.33, 1748.02],
            [51.0, 0.28, 5856.48],
            [49.0, 0.49, 1194.45],
            [41.0, 5.37, 8429.24],
            [41.0, 2.4, 19651.05],
            [39.0, 6.17, 10447.39],
            [37.0, 6.04, 10213.29],
            [37.0, 2.57, 1059.38],
            [36.0, 1.71, 2352.87],
            [36.0, 1.78, 6812.77],
            [33.0, 0.59, 17789.85],
            [30.0, 0.44, 83996.85],
            [30.0, 2.74, 1349.87],
            [25.0, 3.16, 4690.48],
        ];
        $L1terms = [
            [628331966747.0, 0.0, 0.0],
            [206059.0, 2.678235, 6283.07585],
            [4303.0, 2.6351, 12566.1517],
            [425.0, 1.59, 3.523],
            [119.0, 5.796, 26.298],
            [109.0, 2.966, 1577.344],
            [93.0, 2.59, 18849.23],
            [72.0, 1.14, 529.69],
            [68.0, 1.87, 398.15],
            [67.0, 4.41, 5507.55],
            [59.0, 2.89, 5223.69],
            [56.0, 2.17, 155.42],
            [45.0, 0.4, 796.3],
            [36.0, 0.47, 775.52],
            [29.0, 2.65, 7.11],
            [21.0, 5.34, 0.98],
            [19.0, 1.85, 5486.78],
            [19.0, 4.97, 213.3],
            [17.0, 2.99, 6275.96],
            [16.0, 0.03, 2544.31],
            [16.0, 1.43, 2146.17],
            [15.0, 1.21, 10977.08],
            [12.0, 2.83, 1748.02],
            [12.0, 3.26, 5088.63],
            [12.0, 5.27, 1194.45],
            [12.0, 2.08, 4694.0],
            [11.0, 0.77, 553.57],
            [10.0, 1.3, 6286.6],
            [10.0, 4.24, 1349.87],
            [9.0, 2.7, 242.73],
            [9.0, 5.64, 951.72],
            [8.0, 5.3, 2352.87],
            [6.0, 2.65, 9437.76],
            [6.0, 4.67, 4690.48],
        ];
        $L2terms = [
            [52919.0, 0.0, 0.0],
            [8720.0, 1.0721, 6283.0758],
            [309.0, 0.867, 12566.152],
            [27.0, 0.05, 3.52],
            [16.0, 5.19, 26.3],
            [16.0, 3.68, 155.42],
            [10.0, 0.76, 18849.23],
            [9.0, 2.06, 77713.77],
            [7.0, 0.83, 775.52],
            [5.0, 4.66, 1577.34],
            [4.0, 1.03, 7.11],
            [4.0, 3.44, 5573.14],
            [3.0, 5.14, 796.3],
            [3.0, 6.05, 5507.55],
            [3.0, 1.19, 242.73],
            [3.0, 6.12, 529.69],
            [3.0, 0.31, 398.15],
            [3.0, 2.28, 553.57],
            [2.0, 4.38, 5223.69],
            [2.0, 3.75, 0.98],
        ];
        $L3terms = [
            [289.0, 5.844, 6283.076],
            [35.0, 0.0, 0.0],
            [17.0, 5.49, 12566.15],
            [3.0, 5.2, 155.42],
            [1.0, 4.72, 3.52],
            [1.0, 5.3, 18849.23],
            [1.0, 5.97, 242.73],
        ];
        $L4terms = [
            [114.0, 3.142, 0.0],
            [8.0, 4.13, 6283.08],
            [1.0, 3.84, 12566.15],
        ];
        $L5terms = [
            [1.0, 3.14, 0.0],
        ];

        $vsop = static function (array $terms) use ($t): float {
            $s = 0.0;
            foreach ($terms as [$a, $b, $c]) {
                $s += $a * cos($b + $c * $t);
            }

            return $s / 100000000.0;
        };

        $earthLon = $vsop($L0terms)
                  + $vsop($L1terms) * $t
                  + $vsop($L2terms) * $t * $t
                  + $vsop($L3terms) * $t * $t * $t
                  + $vsop($L4terms) * $t * $t * $t * $t
                  + $vsop($L5terms) * $t * $t * $t * $t * $t;

        // Solar longitude calculation.
        $twoPi = 2.0 * M_PI;
        $earthLonNorm = $earthLon - $twoPi * floor($earthLon / $twoPi);
        $sunLon = rad2deg($earthLonNorm) + 180.0;

        // Vsop87Astronomy
        $omega = 125.04 - 1934.136 * (($jde - $J2000) / 36525.0);
        $apparent = $sunLon - 0.00569 - 0.00478 * sin(deg2rad($omega));

        return fmod($apparent + 360.0, 360.0);
    }

    /**
     * New moon calculation.
     *
     * MeeusAstronomical Algorithms47 k = (year - 2000) * 12.3685
     *
     * @param float $jde Julian Ephemeris Day.
     * @return float Result value.
     */
    private function newMoonK(float $jde): float
    {
        $year = 2000.0 + ($jde - 2451545.0) / 365.25;

        return round(($year - 2000.0) * 12.3685);
    }

    /**
     * New moon calculation.
     *
     * MeeusAstronomical Algorithms47 Table 47.a
     *
     * @param float $k New moon number.
     * @return float Result value.
     */
    private function newMoonJde(float $k): float
    {
        $T = $k / 1236.85;

        $jde = 2451550.09766
             + 29.530588861 * $k
             + 0.00015437 * $T * $T
             - 0.000000150 * $T * $T * $T
             + 0.00000000073 * $T * $T * $T * $T;

        // Implementation note.
        $M = deg2rad(2.5534 + 29.10535670 * $k - 0.0000014 * $T * $T);
        // Implementation note.
        $Mprime = deg2rad(201.5643 + 385.81693528 * $k + 0.0107582 * $T * $T + 0.00001238 * $T * $T * $T);
        // Implementation note.
        $F = deg2rad(160.7108 + 390.67050284 * $k - 0.0016118 * $T * $T - 0.00000227 * $T * $T * $T);
        // Solar longitude calculation.
        $omega = deg2rad(124.7746 - 1.56375588 * $k + 0.0020672 * $T * $T + 0.00000215 * $T * $T * $T);

        $jde += -0.40720 * sin($Mprime)
              + 0.17241 * sin($M)
              + 0.01608 * sin(2.0 * $Mprime)
              + 0.01039 * sin(2.0 * $F)
              + 0.00739 * sin($Mprime - $M)
              - 0.00514 * sin($Mprime + $M)
              + 0.00208 * sin(2.0 * $M)
              - 0.00111 * sin($Mprime - 2.0 * $F)
              - 0.00057 * sin($Mprime + 2.0 * $F)
              + 0.00056 * sin(2.0 * $Mprime + $M)
              - 0.00042 * sin(3.0 * $Mprime)
              + 0.00042 * sin($M + 2.0 * $F)
              + 0.00038 * sin($M - 2.0 * $F)
              - 0.00024 * sin(2.0 * $Mprime - $M)
              - 0.00017 * sin($omega)
              - 0.00007 * sin($Mprime + 2.0 * $M)
              + 0.00004 * sin(2.0 * $Mprime - 2.0 * $F)
              + 0.00004 * sin(3.0 * $M)
              + 0.00003 * sin($Mprime + $M - 2.0 * $F)
              + 0.00003 * sin(2.0 * $Mprime + 2.0 * $F)
              - 0.00003 * sin($Mprime + $M + 2.0 * $F)
              + 0.00003 * sin($Mprime - $M + 2.0 * $F)
              - 0.00002 * sin($Mprime - $M - 2.0 * $F)
              - 0.00002 * sin(3.0 * $Mprime + $M)
              + 0.00002 * sin(4.0 * $Mprime);

        return $jde;
    }

    /**
     * Gregorian calendar handling.
     *
     * @param int $year Target Gregorian year.
     * @param int $month Target month.
     * @param int $day Target day.
     * @return float Result value.
     */
    private function g2jd(int $year, int $month, int $day): float
    {
        if ($month <= 2) {
            $year--;
            $month += 12;
        }
        $a = (int) ($year / 100);
        $b = 2 - $a + (int) ($a / 4);

        return (int) (365.25 * ($year + 4716)) + (int) (30.6001 * ($month + 1)) + $day + $b - 1524.5;
    }

    /**
     * Gregorian calendar handling.
     *
     * MeeusAstronomical Algorithms7
     *
     * @param float $jde Julian Ephemeris Day.
     * @return array{year: int, month: int, day: int}
     */
    private function jdeToGregorian(float $jde): array
    {
        $jd = $jde + 0.5;
        $z = (int) $jd;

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

        return ['year' => $year, 'month' => $month, 'day' => $day];
    }
}
