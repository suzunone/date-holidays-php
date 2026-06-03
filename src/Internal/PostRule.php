<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays\Internal;

/**
 * PostRule calendar event.
 *
 * Rule behavior.
 * Implementation note.
 * JavaScript PostRule.js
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
class PostRule
{
    /** @var array<string,|null */
    private ?array $ruleSet;

    /** @var array<string, */
    private array $holidays;

    /** @var CalEvent[] */
    private array $events = [];

    /**
     * Constructor.
     *
     * @param string $ruleStr Value.
     * @param array<string, mixed> $opts
     * Rule behavior.
     */
    public function __construct(private string $ruleStr, private array $opts, array &$holidays)
    {
        $this->holidays = &$holidays;
        $this->ruleSet = $holidays[$this->ruleStr] ?? null;
    }

    /**
     * PostRule calendar event.
     *
     * @param CalEvent $calEvent Value.
     * @return void
     */
    public function push(CalEvent $calEvent): void
    {
        $this->events[] = $calEvent;
    }

    /**
     * Rule behavior.
     *
     * Rule behavior.
     * @param array $rule
     * @param int $year Target Gregorian year.
     * @return void
     * @throws \Exception
     */
    public function resolve(array $rule, int $year): void
    {
        match ($rule['rule'] ?? '') {
            'bridge' => $this->bridge($rule, $year),
            'ruleIfHoliday' => $this->ruleIfHoliday($rule, $year),
            default => null,
        };
    }

    /**
     * PostRule calendar event.
     *
     * Disabled-period handling.
     *
     * @param int $year Target Gregorian year.
     * @return CalEvent Result value.
     * @throws \Exception
     */
    public function getEvent(int $year): CalEvent
    {
        $active = ($this->ruleSet !== null) ? ($this->ruleSet['active'] ?? null) : null;
        $this->disable($year);
        $ev = $this->events[0];
        $ev->filterActive($year, $active);

        return $ev;
    }

    /**
     * Rule behavior.
     *
     * Holiday behavior.
     * Disabled-period handling.
     *
     * Rule behavior.
     * @param array $rule
     * @param int $year Target Gregorian year.
     * @return void
     * @throws \Exception
     */
    private function bridge(array $rule, int $year): void
    {
        $found = array_fill(0, count($this->events), false);
        $found[0] = true;
        $type = $rule['type'] ?? 'public';

        foreach ($this->holidays as $holidayData) {
            $dateFn = $holidayData['fn'] ?? null;
            if ($dateFn instanceof DateFn && $dateFn->ruleStr !== $this->ruleStr) {
                $tmpEv = $dateFn->inYear($year);
                $tmpEvType = $holidayData['type'] ?? 'public';

                $eventsCount = count($this->events);
                for ($i = 1; $i < $eventsCount; $i++) {
                    if ($found[$i]) {
                        continue;
                    }

                    if ($tmpEvType === $type && $tmpEv->event !== null && $tmpEv->event->isEqualDate($this->events[$i])) {
                        $found[$i] = true;
                    }
                }
            }

            // Implementation note.
            if (!in_array(false, $found, true)) {
                break;
            }
        }

        if (in_array(false, $found, true)) {
            $this->events[0]->reset();
        }
    }

    /**
     * Rule behavior.
     *
     * Holiday behavior.
     *
     * Rule behavior.
     * @param array $rule
     * @param int $year Target Gregorian year.
     * @return void
     * @throws \Exception
     */
    private function ruleIfHoliday(array $rule, int $year): void
    {
        $type = $rule['type'] ?? 'public';

        foreach ($this->holidays as $holidayData) {
            $dateFn = $holidayData['fn'] ?? null;
            if ($dateFn instanceof DateFn && $dateFn->ruleStr !== $this->ruleStr) {
                $tmpEv = $dateFn->inYear($year);
                $tmpEvType = $holidayData['type'] ?? 'public';

                foreach ($this->events as $event) {
                    if ($tmpEvType === $type && $tmpEv->event !== null && $tmpEv->event->isEqualDate($event)) {
                        (new Rule($event))->resolve(array_merge($rule, ['rule' => 'dateDir']));

                        return;
                    }
                }
            }
        }
    }

    /**
     * Disabled-period handling.
     *
     * opts['disable']
     * Date handling.
     * Disabled-period handling.
     *
     * @param int $year Target Gregorian year.
     * @return void
     * @throws \Exception
     */
    private function disable(int $year): void
    {
        $disable = $this->opts['disable'] ?? [];
        $enable = $this->opts['enable'] ?? [];

        if (empty($disable)) {
            return;
        }

        $ev = $this->events[0];

        // Date handling.
        $tmpEv = self::findEventInYear($year, $disable);
        if ($tmpEv !== null) {
            if ($tmpEv->isEqualDate($ev)) {
                $ev->reset();
                $tmpEv2 = self::findEventInYear($year, $enable);
                if ($tmpEv2 !== null) {
                    $this->events[0] = $tmpEv2;
                }
            }

            return;
        }

        // Disabled-period handling.
        [$disableYear, $disableMonth] = self::findDisabled($year, $disable);
        if ($disableYear !== null) {
            $ev->filterDisabled($disableYear, $disableMonth);
        }
    }

    /**
     * Date handling.
     *
     * @param int $year Target Gregorian year.
     * @param string[] $arr Value.
     * @return CalEvent|null Result value.
     * @throws \Exception
     */
    private static function findEventInYear(int $year, array $arr): ?CalEvent
    {
        foreach ($arr as $item) {
            $parts = array_map(intval(...), explode('-', $item));
            [$y, $m, $d] = array_pad($parts, 3, 0);
            if ($y === $year && $m > 0 && $d > 0) {
                return (new CalEvent(['year' => $y, 'month' => $m, 'day' => $d]))->inYear($y);
            }
        }

        return null;
    }

    /**
     * Date handling.
     *
     * @param int $year Target Gregorian year.
     * @param string[] $arr Value.
     * @return array{int|null, Result value.
     */
    private static function findDisabled(int $year, array $arr): array
    {
        foreach ($arr as $item) {
            $parts = array_map(intval(...), explode('-', $item));
            [$y, $m] = array_pad($parts, 2, 0);
            if ($y === $year) {
                return [$y, $m > 0 ? $m : null];
            }
        }

        return [null, null];
    }
}
