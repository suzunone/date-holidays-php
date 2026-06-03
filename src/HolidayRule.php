<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays;

/**
 * Rule behavior.
 * JavaScript HolidayRule.js
 *
 * @see https://github.com/commenthol/date-holidays
 * @see https://github.com/commenthol/date-holidays-parser
 * @category    DateTime
 * @package     DateHolidays
 * @subpackage  DateHolidays
 * @author      Suzunone <suzunone.eleven@gmail.com>
 * @copyright   Suzunone
 * @license     ISC and CC-BY-3.0
 * @link        https://github.com/suzunone/date-holidays-php
 * @see         https://github.com/suzunone/date-holidays-php
 * @since       1.0.0
 */
class HolidayRule
{
    /** @var string */
    public string $rule = '';

    /** @var string|array */
    public string|array $name = '';

    /** @var string */
    public string $type = 'public';

    /** @var bool */
    public bool $substitute = false;

    /** @var array */
    public array $active = [];

    /** @var string[] */
    public array $disable = [];

    /** @var string[] */
    public array $enable = [];

    /** @var string|null */
    public ?string $note = null;

    /**
     * Constructor.
     *
     * Rule behavior.
     */
    public function __construct(array $ruleObj)
    {
        foreach ($ruleObj as $key => $value) {
            if ($key !== 'fn' && $key !== 'opts') {
                $this->$key = $value;
            }
        }
    }

    /**
     * Rule behavior.
     *
     * @param int $year Target Gregorian year.
     * @param int|null $month Target month.
     */
    public function disableIn(int $year, ?int $month = null): void
    {
        if (!$year) {
            return;
        }

        $monthStr = null;
        if ($month !== null && $month >= 1 && $month <= 12) {
            $monthStr = $month < 10 ? '0' . $month : (string) $month;
        }

        $dateStr = $monthStr !== null ? "$year-$monthStr" : (string) $year;
        $this->disable[] = $dateStr;
        sort($this->disable);
    }
}
