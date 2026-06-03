<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays\Internal;

/**
 * CalEvent calendar event.
 * Rule behavior.
 * JavaScript CalEvent.js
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
class CalEvent
{
    /** @var CalDate[] */
    public array $dates = [];

    /** @var mixed */
    public mixed $opts;

    /** @var bool|null */
    public ?bool $substitute;

    /** @var int|null */
    public ?int $offset;

    /**
     * Implementation note.
     * from/to
     *
     * @var array<array{from?: \DateTimeImmutable, to?: \DateTimeImmutable}>|null
     */
    public ?array $active = null;

    /**
     * Constructor.
     *
     * @param array<string, mixed>|CalDate|null $opts
     * array : year, month, day, offset, substitute
     * CalDate :
     * null :
     */
    public function __construct(array|CalDate|null $opts = null)
    {
        if ($opts instanceof CalDate) {
            $this->opts = $opts;
        } elseif (is_array($opts)) {
            $this->opts = $opts;
            $this->substitute = isset($opts['substitute']) ? (bool) $opts['substitute'] : null;
            $this->offset = isset($opts['offset']) ? (int) $opts['offset'] : null;

            if (isset($opts['active'])) {
                $this->active = $opts['active'];
            }
        } else {
            $this->opts = null;
            $this->substitute = null;
            $this->offset = null;
        }
    }

    /**
     * Date handling.
     *
     * @param self $calEvent Value.
     * @return void
     */
    public function push(self $calEvent): void
    {
        foreach ($calEvent->dates as $date) {
            $this->dates[] = $date;
        }
    }

    /**
     * Date handling.
     *
     * @return void
     */
    public function reset(): void
    {
        $this->dates = [];
    }

    /**
     * Date handling.
     *
     * Date handling.
     * Add the expected value.
     *
     * @param int $year Target Gregorian year.
     * @return static
     * @throws \Exception
     */
    public function inYear(int $year): static
    {
        $d = new CalDate($this->opts);
        $d->setOffset($this->offset ?? 0);

        // Implementation note.
        if ($d->year !== 0 && $d->year !== $year) {
            return $this;
        }

        $d->year = $year;
        $this->dates[] = $d;

        return $this;
    }

    /**
     * Date handling.
     *
     * @param self $other Value.
     * @return bool Result value.
     */
    public function isEqualDate(self $other): bool
    {
        foreach ($this->dates as $date) {
            if ($date->_filter) {
                continue; // Date handling.
            }

            foreach ($other->dates as $otherDate) {
                if ($otherDate->_filter) {
                    continue; // Date handling.
                }

                if ($date->isEqualDate($otherDate)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Date handling.
     *
     * @param int $year Target Gregorian year.
     * @param int|null $month Target month.
     * @return static
     */
    public function filterDisabled(int $year, ?int $month): static
    {
        foreach ($this->dates as $date) {
            if ($date->year !== $year) {
                continue;
            }

            if ($month !== null && $date->month !== $month) {
                continue;
            }

            $date->_filter = true;
        }

        return $this;
    }

    /**
     * Date handling.
     *
     * @param int $year Target Gregorian year.
     * @param array<array{from?: \DateTimeImmutable, to?: \DateTimeImmutable}>|null $active null $this->active
     * @return static
     * @throws \Exception
     */
    public function filterActive(int $year, ?array $active = null): static
    {
        $activeRanges = $active ?? $this->active;

        foreach ($this->dates as $date) {
            // Filter behavior.
            if ($date->_filter) {
                continue;
            }

            if (!$this->isActive($date, $activeRanges, $year)) {
                $date->_filter = true;
            }
        }

        return $this;
    }

    /**
     * Date handling.
     *
     * @param CalDate $date Value.
     * @param array<array{from?: \DateTimeImmutable, to?: \DateTimeImmutable}>|null $activeRanges
     * @param int $year Target Gregorian year.
     * @return bool
     * @throws \Exception
     */
    protected function isActive(CalDate $date, ?array $activeRanges, int $year): bool
    {
        if (empty($activeRanges)) {
            return $date->year === $year;
        }

        if ($date->year !== $year) {
            return false;
        }

        $dateObj = $date->toDate();

        foreach ($activeRanges as $range) {
            $from = $range['from'] ?? null;
            $to = $range['to'] ?? null;

            if ($from !== null && $to !== null) {
                if ($from <= $dateObj && $dateObj < $to) {
                    return true;
                }
            } elseif ($from !== null) {
                if ($from <= $dateObj) {
                    return true;
                }
            } elseif ($to !== null) {
                if ($dateObj < $to) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Implementation note.
     *
     * 'from' 'to' 'to'
     * $active 'to'
     * Add the expected value.
     *
     * @param array{from?: \DateTimeImmutable, to?: \DateTimeImmutable} $active
     * @return static
     */
    public function setActive(array $active): static
    {
        if ($this->active === null) {
            $this->active = [];
        }

        // 'to' from to
        if (isset($active['to']) && !isset($active['from'])) {
            $count = count($this->active);
            for ($i = $count - 1; $i >= 0; $i--) {
                if (isset($this->active[$i]['from']) && !isset($this->active[$i]['to'])) {
                    $this->active[$i]['to'] = $active['to'];

                    return $this;
                }
            }
        }

        $this->active[] = $active;

        return $this;
    }

    /**
     * Holiday behavior.
     *
     * @param string|null $timezone Timezone.
     * @return array<int, array{date: string, start: \DateTimeImmutable, end: \DateTimeImmutable, substitute?: true}>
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

            $entry = [
                'date' => $calDate->toString(),
                'start' => $calDate->toTimezone($timezone),
                'end' => $calDate->toEndDate()->toTimezone($timezone),
            ];

            if ($this->substitute || $date->substitute) {
                $entry['substitute'] = true;
            }

            $result[] = $entry;
        }

        return $result;
    }
}
