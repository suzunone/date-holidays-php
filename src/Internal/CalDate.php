<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays\Internal;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Date handling.
 * JavaScript caldate npm
 *
 * Timezone handling.
 *
 * @see https://github.com/commenthol/date-holidays
 * @see https://github.com/commenthol/date-holidays-parser
 * @category    DateTime
 * @package     DateHolidays
 * @subpackage  Internal
 * @author      Suzunone <suzunone.eleven@gmail.com>
 * @copyright   Suzunone
 * @license     ISC and CC-BY-3.0
 * @link        https://github.com/suzunone/date-holidays-php
 * @see         https://github.com/suzunone/date-holidays-php
 * @since       1.0.0
 */
class CalDate
{
    /** @var int */
    public int $year;

    /** @var int */
    public int $month;

    /** @var int */
    public int $day;

    /** @var int */
    public int $hour = 0;

    /** @var int */
    public int $minute = 0;

    /** @var int */
    public int $second = 0;

    /** @var int */
    public int $duration = 24;

    /** @var bool */
    public bool $substitute = false;

    /** @var bool */
    public bool $_filter = false;

    /** @var bool */
    public bool $_lock = false;

    /**
     * Constructor.
     *
     * @param array<string, mixed>|CalDate|null $opts
     * array : year, month, day, hour, minute, second
     * CalDate :
     * null :
     */
    public function __construct(array|self|null $opts = null)
    {
        if ($opts instanceof self) {
            $this->year = $opts->year;
            $this->month = $opts->month;
            $this->day = $opts->day;
            $this->hour = $opts->hour;
            $this->minute = $opts->minute;
            $this->second = $opts->second;
            $this->duration = $opts->duration;
            $this->substitute = $opts->substitute;
            $this->_filter = $opts->_filter;
            $this->_lock = $opts->_lock;
        } elseif (is_array($opts)) {
            $this->year = (int) ($opts['year'] ?? 0);
            $this->month = (int) ($opts['month'] ?? 1);
            $this->day = (int) ($opts['day'] ?? 1);
            $this->hour = (int) ($opts['hour'] ?? 0);
            $this->minute = (int) ($opts['minute'] ?? 0);
            $this->second = (int) ($opts['second'] ?? 0);
        } else {
            $this->year = 0;
            $this->month = 1;
            $this->day = 1;
        }
    }

    /**
     * Date handling.
     *
     * @param int $days Value.
     * @return static
     * @throws \Exception
     */
    public function setOffset(int $days): static
    {
        if ($days === 0) {
            return $this;
        }

        $m = str_pad((string) $this->month, 2, '0', STR_PAD_LEFT);
        $d = str_pad((string) $this->day, 2, '0', STR_PAD_LEFT);
        $dt = new DateTimeImmutable("$this->year-$m-$d", new DateTimeZone('UTC'));

        $sign = $days >= 0 ? '+' : '-';
        $absDays = abs($days);
        $dt = $dt->modify("$sign$absDays days");

        $this->year = (int) $dt->format('Y');
        $this->month = (int) $dt->format('n');
        $this->day = (int) $dt->format('j');

        return $this;
    }

    /**
     * Implementation note.
     *
     * @param int $hour Value.
     * @param int $minute Value.
     * @return static
     */
    public function setTime(int $hour, int $minute): static
    {
        $this->hour = $hour;
        $this->minute = $minute;

        return $this;
    }

    /**
     * Return the expected value.
     *
     * @return int
     */
    public function getDay(): int
    {
        $m = str_pad((string) $this->month, 2, '0', STR_PAD_LEFT);
        $d = str_pad((string) $this->day, 2, '0', STR_PAD_LEFT);

        return (int) (new DateTimeImmutable("$this->year-$m-$d"))->format('w');
    }

    /**
     * Convert the value.
     *
     * @return \DateTimeImmutable
     * @throws \Exception
     */
    public function toDate(): DateTimeImmutable
    {
        $dateStr = sprintf(
            '%04d-%02d-%02d %02d:%02d:%02d',
            $this->year,
            $this->month,
            $this->day,
            $this->hour,
            $this->minute,
            $this->second
        );

        return new DateTimeImmutable($dateStr, new DateTimeZone('UTC'));
    }

    /**
     * Timezone handling.
     *
     * @param string|null $timezone Timezone.
     * null UTC
     * @return \DateTimeImmutable
     * @throws \Exception
     */
    public function toTimezone(?string $timezone): DateTimeImmutable
    {
        $utcDate = $this->toDate();

        if ($timezone === null) {
            return $utcDate;
        }

        $tz = new DateTimeZone($timezone);

        return $utcDate->setTimezone($tz);
    }

    /**
     * Date handling.
     *
     * @return static
     * @throws \Exception
     */
    public function toEndDate(): static
    {
        $end = new static($this);

        $dt = new DateTimeImmutable(
            sprintf('%04d-%02d-%02d %02d:%02d:%02d', $this->year, $this->month, $this->day, $this->hour, $this->minute, $this->second),
            new DateTimeZone('UTC')
        );

        $dt = $dt->modify("+$this->duration hours");

        $end->year = (int) $dt->format('Y');
        $end->month = (int) $dt->format('n');
        $end->day = (int) $dt->format('j');
        $end->hour = (int) $dt->format('G');
        $end->minute = (int) $dt->format('i');
        $end->second = (int) $dt->format('s');

        return $end;
    }

    /**
     * Return the expected value.
     *
     * @return string
     */
    public function toString(): string
    {
        return sprintf(
            '%04d-%02d-%02d %02d:%02d:%02d',
            $this->year,
            $this->month,
            $this->day,
            $this->hour,
            $this->minute,
            $this->second
        );
    }

    /**
     * Date handling.
     *
     * @param CalDate $other Value.
     * @return bool
     */
    public function isEqualDate(self $other): bool
    {
        return $this->year === $other->year
            && $this->month === $other->month
            && $this->day === $other->day;
    }
}
