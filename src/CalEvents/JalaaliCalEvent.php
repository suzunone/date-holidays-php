<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays\CalEvents;

use Suzunone\DateHolidays\Internal\CalDate;
use Suzunone\DateHolidays\Internal\CalEvent;

/**
 * JalaaliCalEvent calendar event.
 *
 * jalaali-js PHP
 * Date handling.
 *
 * @see https://github.com/commenthol/date-holidays-parser/blob/master/src/Jalaali.js
 * @see https://github.com/jalaali/jalaali-js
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
class JalaaliCalEvent extends CalEvent
{
    /**
     * Date handling.
     *
     * opts year
     * Gregorian calendar handling.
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

        $jMonth = (int) ($opts['month'] ?? 1);
        $jDay = (int) ($opts['day'] ?? 1);

        // Gregorian calendar handling.
        $nowruz = $this->toJalaali($year);

        if (isset($opts['year']) && (int) $opts['year'] !== $nowruz['jy']) {
            return $this;
        }

        $jYear = isset($opts['year']) ? (int) $opts['year'] : $nowruz['jy'];

        $greg = $this->toGregorian($jYear, $jMonth, $jDay);

        $d = (new CalDate([
            'year' => $greg['gy'],
            'month' => $greg['gm'],
            'day' => $greg['gd'],
        ]))->setOffset($this->offset ?? 0);

        $this->dates[] = $d;

        return $this;
    }

    /**
     * Gregorian calendar handling.
     *
     * @param int $gy Value.
     * @return array{jy: int, jm: int, jd: int}
     */
    private function toJalaali(int $gy): array
    {
        return $this->d2j($this->g2d($gy, 1, 1));
    }

    /**
     * Gregorian calendar handling.
     *
     * @param int $jy Value.
     * @param int $jm Value.
     * @param int $jd Value.
     * @return array{gy: int, gm: int, gd: int}
     */
    private function toGregorian(int $jy, int $jm, int $jd): array
    {
        return $this->d2g($this->j2d($jy, $jm, $jd));
    }

    /**
     * Gregorian calendar handling.
     *
     * @param int $gy Value.
     * @param int $gm Value.
     * @param int $gd Value.
     * @return int Result value.
     */
    private function g2d(int $gy, int $gm, int $gd): int
    {
        $d = (int) (365.25 * ($gy + 4716)) + (int) (30.6001 * ($gm + 1)) + $gd - 1524;
        if ($d > 2299160) {
            $d = $d + 2 - (int) ($gy / 100) + (int) ($gy / 400);
        }

        return $d;
    }

    /**
     * Gregorian calendar handling.
     *
     * @param int $jd Value.
     * @return array{gy: int, gm: int, gd: int}
     */
    private function d2g(int $jd): array
    {
        $b = 0;
        if ($jd > 2299160) {
            $a = $jd + 32044;
            $b = (int) ((4 * $a + 3) / 146097);
            $c = $a - (int) ($b * 146097 / 4);
        } else {
            $c = $jd + 32082;
        }
        $d = (int) ((4 * $c + 3) / 1461);
        $e = $c - (int) (1461 * $d / 4);
        $m = (int) ((5 * $e + 2) / 153);

        $gd = $e - (int) ((153 * $m + 2) / 5) + 1;
        $gm = $m + 3 - 12 * (int) ($m / 10);
        $gy = $b * 100 + $d - 4800 + (int) ($m / 10);

        return ['gy' => $gy, 'gm' => $gm, 'gd' => $gd];
    }

    /**
     * Calculate the expected value.
     *
     * jalaali-js jalCal()
     * Gregorian calendar handling.
     *
     * @param int $jy Value.
     * @return array{leap: int, gy: int, march: int}
     */
    private function jalCal(int $jy): array
    {
        $breaks = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];
        $gy = $jy + 621;
        $leapJ = -14;
        $jp = $breaks[0];
        $jump = 0;

        $breaksCount = count($breaks);
        for ($i = 1; $i < $breaksCount; $i++) {
            $jm = $breaks[$i];
            $jump = $jm - $jp;
            if ($jy < $jm) {
                break;
            }
            $leapJ += (int) ($jump / 33) * 8 + (int) (($jump % 33) / 4);
            $jp = $jm;
        }

        $n = $jy - $jp;
        $leapJ += (int) ($n / 33) * 8 + (int) ((($n % 33) + 3) / 4);

        if (($jump % 33) === 4 && ($jump - $n) === 4) {
            $leapJ++;
        }

        $leapG = (int) ($gy / 4) - (int) (((int) ($gy / 100) + 1) * 3 / 4) - 150;
        $march = 20 + $leapJ - $leapG;

        if (($jump - $n) < 6) {
            $n = $n - $jump + (int) (($jump + 4) / 33) * 33;
        }

        $leap = ((($n + 1) % 33) - 1) % 4;
        if ($leap === -1) {
            $leap = 4;
        }

        return ['leap' => $leap, 'gy' => $gy, 'march' => $march];
    }

    /**
     * Julian day handling.
     *
     * @param int $jy Value.
     * @param int $jm Value.
     * @param int $jd Value.
     * @return int Result value.
     */
    private function j2d(int $jy, int $jm, int $jd): int
    {
        $r = $this->jalCal($jy);

        return $this->g2d($r['gy'], 3, $r['march'])
            + ($jm <= 6 ? ($jm - 1) * 31 : ($jm - 1) * 30 + 6)
            + $jd - 1;
    }

    /**
     * Julian day handling.
     *
     * @param int $jd Value.
     * @return array{jy: int, jm: int, jd: int}
     */
    private function d2j(int $jd): array
    {
        $gy = $this->d2g($jd)['gy'];
        $jy = $gy - 621;
        $r = $this->jalCal($jy);
        $jd1 = $this->g2d($gy, 3, $r['march']);
        $k = $jd - $jd1;

        if ($k >= 0) {
            if ($k <= 185) {
                $jm = 1 + (int) ($k / 31);
                $jd = ($k % 31) + 1;

                return ['jy' => $jy, 'jm' => $jm, 'jd' => $jd];
            }
            $k -= 186;
        } else {
            $jy--;
            $r = $this->jalCal($jy);
            $k += 179;
            if ($r['leap'] === 1) {
                $k++;
            }
        }

        $jm = 7 + (int) ($k / 30);
        $jd = ($k % 30) + 1;

        return ['jy' => $jy, 'jm' => $jm, 'jd' => $jd];
    }
}
