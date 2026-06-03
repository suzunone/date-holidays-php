<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays\Internal;

use Suzunone\DateHolidays\Parsers\Parser;

/**
 * Rule behavior.
 *
 * Rule behavior.
 * JavaScript DateFn.js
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
class DateFn
{
    /** @var bool */
    public bool $ok;

    /** @var CalEvent|null */
    public ?CalEvent $event = null;

    /** @var array<int, */
    private array $rules;

    /** @var array<string, */
    private array $holidays;

    /** @var array<string, */
    private array $opts;

    /** @var array<int, */
    private array $cache = [];

    /**
     * Constructor.
     *
     * @param string $ruleStr Value.
     * Rule behavior.
     */
    public function __construct(public string $ruleStr, array &$holidays)
    {
        $parser = new Parser();
        $this->rules = $parser->parse($this->ruleStr);
        $this->ok = $parser->error === 0;
        $this->holidays = &$holidays;
        $this->opts = $holidays[$this->ruleStr] ?? [];
    }

    /**
     * Holiday behavior.
     *
     * Calculate the expected value.
     * Return the expected value.
     *
     * @param int $year Target Gregorian year.
     * @return static
     * @throws \Exception
     */
    public function inYear(int $year): static
    {
        if (isset($this->cache[$year])) {
            $this->event = $this->cache[$year];

            return $this;
        }

        $postProc = new PostRule($this->ruleStr, $this->opts, $this->holidays);
        $ruleFn = null;

        foreach ($this->rules as $rule) {
            if (isset($rule['fn'])) {
                $calEvent = CalEventFactory::create($rule)
                    ->inYear($year - 1)
                    ->inYear($year)
                    ->inYear($year + 1);
                $postProc->push($calEvent);
                $ruleFn = new Rule($calEvent);
            } elseif ($ruleFn !== null && $ruleFn->resolve($rule) === true) {
                $postProc->resolve($rule, $year);
            }
        }

        $event = $postProc->getEvent($year);
        $this->cache[$year] = $event;
        $this->event = $event;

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
        if ($this->event === null) {
            return [];
        }

        return $this->event->get($timezone);
    }
}
