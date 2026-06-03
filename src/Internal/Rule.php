<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays\Internal;

/**
 * Rule calendar event.
 *
 * Rule behavior.
 * CalEvent dates
 * JavaScript Rule.js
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
class Rule
{
    /**
     * Sunday case.
     *
     * @var array<string|int, string|int>
     */
    private const DAYS = [
        'sunday' => 0,
        'monday' => 1,
        'tuesday' => 2,
        'wednesday' => 3,
        'thursday' => 4,
        'friday' => 5,
        'saturday' => 6,
        0 => 'sunday',
        1 => 'monday',
        2 => 'tuesday',
        3 => 'wednesday',
        4 => 'thursday',
        5 => 'friday',
        6 => 'saturday',
    ];

    /** @var string|null */
    private ?string $modifier = null;

    /**
     * Constructor.
     *
     * @param CalEvent $calEvent Value.
     */
    public function __construct(private CalEvent $calEvent)
    {
    }

    /**
     * Rule calendar event.
     *
     * @param CalEvent $calEvent Value.
     * @return static
     */
    public function setEvent(CalEvent $calEvent): static
    {
        $this->calEvent = $calEvent;

        return $this;
    }

    /**
     * Rule calendar event.
     *
     * @return CalEvent
     */
    public function getEvent(): CalEvent
    {
        return $this->calEvent;
    }

    /**
     * Implementation note.
     *
     * @param string $modifier Value.
     * @return void
     */
    public function setModifier(string $modifier): void
    {
        $this->modifier = $modifier;
    }

    /**
     * Rule behavior.
     *
     * rule
     * modifier
     *
     * Rule behavior.
     * @return static|bool Result value.
     * @throws \Exception
     */
    public function resolve(array $rule): static|bool
    {
        if (isset($rule['rule'])) {
            if ($rule['rule'] === 'bridge') {
                return $this->bridge();
            }
            if ($rule['rule'] === 'ruleIfHoliday') {
                return $this->ruleIfHoliday();
            }
            match ($rule['rule']) {
                'dateDir' => $this->dateDir($rule),
                'dateIfThen' => $this->dateIfThen($rule),
                'weekday' => $this->weekday($rule),
                'time' => $this->time($rule),
                'duration' => $this->duration($rule),
                'activeFrom' => $this->activeFrom($rule),
                'activeTo' => $this->activeTo($rule),
                'year' => $this->year($rule),
                default => null,
            };
        } elseif (isset($rule['modifier'])) {
            $this->modifier = $rule['modifier'];
        }

        return $this;
    }

    /**
     * Date handling.
     *
     * rule = [
     *   'rule'      => 'dateDir',
     *   'count'     => int,
     * 'weekday' => string, // 'monday' 'day'
     *   'direction' => 'after'|'before'|'next'|'previous',
     * 'omit' => array, //
     * ]
     *
     * Rule behavior.
     * @param array $rule
     * @return void
     * @throws \Exception
     */
    private function dateDir(array $rule): void
    {
        $omitWeekdays = array_filter(
            array_map(
                static fn (string $weekday) => self::DAYS[$weekday] ?? null,
                (array) ($rule['omit'] ?? [])
            ),
            static fn ($v) => $v !== null
        );

        $isOmitDay = static function (int $offset, int $weekday) use ($omitWeekdays): bool {
            $wd = $offset + $weekday;
            while ($wd < 0) {
                $wd += 70;
            }

            return in_array($wd % 7, $omitWeekdays, true);
        };

        foreach ($this->calEvent->dates as $date) {
            $count = ($rule['count'] ?? 1) - 1;
            $weekday = $date->getDay();
            $ruleWeekday = self::DAYS[$rule['weekday']] ?? null;
            $isDirBefore = in_array($rule['direction'] ?? '', ['before', 'previous'], true);

            // next
            if (($rule['direction'] ?? '') === 'next' && $weekday === $ruleWeekday) {
                ++$count;
            }

            if ($rule['weekday'] === 'day') {
                $i = 0;
                if ($isDirBefore) {
                    $offset = ($count + 1) * -1;
                    while ($i++ < 7 && $isOmitDay($offset, $weekday)) {
                        --$offset;
                    }
                } else {
                    $offset = $count + 1;
                    while ($i++ < 7 && $isOmitDay($offset, $weekday)) {
                        ++$offset;
                    }
                }
            } elseif ($isDirBefore) {
                if ($weekday === $ruleWeekday) {
                    $count++;
                }
                $offset = -((7 + $weekday - $ruleWeekday) % 7 + $count * 7);
            } else {
                $offset = (7 - $weekday + $ruleWeekday) % 7 + $count * 7;
            }

            if ($offset !== 0) {
                $date->setOffset($offset);
            }
        }
    }

    /**
     * Date handling.
     *
     * rule = [
     *   'rule'      => 'dateIfThen',
     * 'if' => string[], //
     *   'direction' => 'next'|'previous',
     * 'then' => string, //
     * Rule behavior.
     * ]
     *
     * Rule behavior.
     * @param array $rule
     * @return void
     * @throws \Exception
     */
    private function dateIfThen(array $rule): void
    {
        $prepend = [];

        $this->calEvent->dates = array_map(function (CalDate $date) use ($rule, &$prepend): CalDate {
            if ($date->_lock) {
                return $date;
            }

            $weekday = $date->getDay();

            if (in_array(self::DAYS[$weekday] ?? null, $rule['if'] ?? [], true)) {
                if ($this->modifier === 'and') {
                    $prepend[] = new CalDate($date);
                    $date->substitute = true;
                }

                $date->_filter = false;
                $then = self::DAYS[$rule['then'] ?? ''] ?? null;

                if ($rule['then'] !== null && $then !== null) {
                    if (($rule['direction'] ?? '') === 'previous') {
                        $offset = -1 * ((7 + $weekday - $then) % 7);
                        if (!$offset) {
                            $offset = -7;
                        }
                    } else {
                        $offset = (7 - $weekday + $then) % 7;
                        if (!$offset) {
                            $offset = 7;
                        }
                    }

                    $date->setOffset($offset);
                    $date->_lock = true;

                    if ($this->modifier === 'substitutes') {
                        $date->substitute = true;
                    }
                }

                foreach ($rule['rules'] ?? [] as $subRule) {
                    switch ($subRule['rule'] ?? '') {
                        case 'time':
                            $date->setTime($subRule['hour'], $subRule['minute']);

                            break;
                        case 'duration':
                            $date->duration = $subRule['duration'];

                            break;
                    }
                }
            } elseif ($this->modifier === 'substitutes') {
                $date->_filter = true;
            }

            return $date;
        }, $this->calEvent->dates);

        $this->calEvent->dates = array_merge($prepend, $this->calEvent->dates);
    }

    /**
     * Date handling.
     *
     * rule = [
     *   'rule' => 'weekday',
     * 'if' => string[], //
     * 'not' => bool, // true
     * ]
     *
     * Rule behavior.
     * @param array $rule
     * @return void
     */
    private function weekday(array $rule): void
    {
        $this->calEvent->dates = array_values(array_filter(
            $this->calEvent->dates,
            static function (CalDate $date) use ($rule): bool {
                $weekday = $date->getDay();
                $match = in_array(self::DAYS[$weekday] ?? null, $rule['if'] ?? [], true);

                return ($rule['not'] ?? false) ? !$match : $match;
            }
        ));
    }

    /**
     * Date handling.
     *
     * Rule behavior.
     * @param array $rule
     * @return void
     */
    private function time(array $rule): void
    {
        foreach ($this->calEvent->dates as $date) {
            $date->setTime((int) ($rule['hour'] ?? 0), (int) ($rule['minute'] ?? 0));
        }
    }

    /**
     * Date handling.
     *
     * Rule behavior.
     * @param array $rule
     * @return void
     */
    private function duration(array $rule): void
    {
        foreach ($this->calEvent->dates as $date) {
            $date->duration = (int) ($rule['duration'] ?? 24);
        }
    }

    /**
     * Implementation note.
     *
     * Rule behavior.
     * @param array $rule
     * @return void
     * @throws \Exception
     */
    private function activeFrom(array $rule): void
    {
        $this->calEvent->setActive([
            'from' => (new CalDate($rule))->toDate(),
        ]);
    }

    /**
     * Implementation note.
     *
     * Rule behavior.
     * @param array $rule
     * @return void
     * @throws \Exception
     */
    private function activeTo(array $rule): void
    {
        $this->calEvent->setActive([
            'to' => (new CalDate($rule))->toDate(),
        ]);
    }

    /**
     * Date handling.
     *
     * rule = [
     *   'rule'        => 'year',
     *   'cardinality' => 'leap'|'non-leap'|'even'|'odd'|null,
     *   'every'       => int|null,
     *   'since'       => int|null,
     * ]
     *
     * 'even' year % 2 === 0 2024, 2026 ...
     * 'odd' year % 2 !== 0 2023, 2025 ...
     * 'every' + 'since' (year - since) % every === 0
     *
     * Rule behavior.
     * @param array $rule
     * @return void
     */
    private function year(array $rule): void
    {
        $this->calEvent->dates = array_values(array_filter(
            $this->calEvent->dates,
            function (CalDate $date) use ($rule): bool {
                if ($rule['cardinality'] !== null) {
                    return match ($rule['cardinality']) {
                        'leap' => $this->isLeapYear($date->year),
                        'non-leap' => !$this->isLeapYear($date->year),
                        'even' => ($date->year + 1) % 2 !== 0,
                        'odd' => $date->year % 2 !== 0,
                        default => false,
                    };
                }
                if ($rule['every'] !== null && $rule['since'] !== null) {
                    return ($date->year - $rule['since']) % $rule['every'] === 0;
                }

                return false;
            }
        ));
    }

    /**
     * Return the expected value.
     *
     * @return bool Result value.
     */
    private function bridge(): bool
    {
        return true;
    }

    /**
     * Holiday behavior.
     *
     * @return bool Result value.
     */
    private function ruleIfHoliday(): bool
    {
        return true;
    }

    /**
     * Leap-month or leap-year handling.
     *
     * @param int $year Target Gregorian year.
     * @return bool Result value.
     */
    private function isLeapYear(int $year): bool
    {
        return ($year % 400 === 0) || ($year % 4 === 0 && $year % 100 !== 0);
    }
}
