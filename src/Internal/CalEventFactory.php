<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays\Internal;

use Suzunone\DateHolidays\CalEvents\BengaliRevisedCalEvent;
use Suzunone\DateHolidays\CalEvents\ChineseCalEvent;
use Suzunone\DateHolidays\CalEvents\EasterCalEvent;
use Suzunone\DateHolidays\CalEvents\EquinoxCalEvent;
use Suzunone\DateHolidays\CalEvents\HebrewCalEvent;
use Suzunone\DateHolidays\CalEvents\HijriCalEvent;
use Suzunone\DateHolidays\CalEvents\JalaaliCalEvent;
use Suzunone\DateHolidays\CalEvents\JulianCalEvent;

/**
 * CalEvent
 *
 * Return the expected value.
 * JavaScript CalEventFactory.js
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
class CalEventFactory
{
    /**
     * Return the expected value.
     *
     * fn :
     * - 'easter' / 'orthodox' -> EasterCalEvent
     * Julian day handling.
     * - 'islamic' -> HijriCalEvent
     * - 'hebrew' -> HebrewCalEvent
     * - 'jalaali' -> JalaaliCalEvent
     * - 'chinese' / 'korean' / 'vietnamese' -> ChineseCalEvent
     * - 'equinox' -> EquinoxCalEvent
     * - 'bengali-revised' -> BengaliRevisedCalEvent
     * Gregorian calendar handling.
     *
     * CalEventFactory calendar event.
     * @return CalEvent Result value.
     */
    public static function create(array $opts): CalEvent
    {
        return match ($opts['fn'] ?? 'gregorian') {
            'easter', 'orthodox' => new EasterCalEvent($opts),
            'julian' => new JulianCalEvent($opts),
            'islamic' => new HijriCalEvent($opts),
            'hebrew' => new HebrewCalEvent($opts),
            'jalaali' => new JalaaliCalEvent($opts),
            'chinese', 'korean', 'vietnamese' => new ChineseCalEvent($opts),
            'equinox' => new EquinoxCalEvent($opts),
            'bengali-revised' => new BengaliRevisedCalEvent($opts),
            default => new CalEvent($opts),
        };
    }
}
