<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays\Parsers;

/**
 * Rule behavior.
 *
 * date-holidays-parser (JavaScript) Parser.js PHP 8.2
 *
 * @see https://github.com/commenthol/date-holidays
 * @see https://github.com/commenthol/date-holidays-parser
 * @category    DateTime
 * @package     DateHolidays
 * @subpackage  Parsers
 * @author      Suzunone <suzunone.eleven@gmail.com>
 * @copyright   Suzunone
 * @license     ISC and CC-BY-3.0
 * @link        https://github.com/suzunone/date-holidays-php
 * @see         https://github.com/suzunone/date-holidays-php
 * @since       1.0.0
 */
class Parser
{
    /** @var string[] */
    private const WEEKDAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    /** @var string[] */
    private const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'];

    /** @var string[] */
    private const ISLAMIC_MONTHS = ['Muharram', 'Safar', 'Rabi al-awwal', 'Rabi al-thani',
        'Jumada al-awwal', 'Jumada al-thani', 'Rajab', 'Shaban', 'Ramadan',
        'Shawwal', 'Dhu al-Qidah', 'Dhu al-Hijjah'];

    /** @var string[] */
    private const HEBREW_MONTHS = ['Nisan', 'Iyyar', 'Sivan', 'Tamuz', 'Av', 'Elul',
        'Tishrei', 'Cheshvan', 'Kislev', 'Tevet', 'Shvat', 'AdarII', 'Adar'];

    /** @var string[] */
    private const JALAALI_MONTHS = ['Farvardin', 'Ordibehesht', 'Khordad', 'Tir', 'Mordad',
        'Shahrivar', 'Mehr', 'Aban', 'Azar', 'Dey', 'Bahman', 'Esfand'];

    // Implementation note.
    private const PAT_WEEKDAYS = '[Ss]unday|[Mm]onday|[Tt]uesday|[Ww]ednesday|[Tt]hursday|[Ff]riday|[Ss]aturday|day';

    private const PAT_MONTHS = 'January|February|March|April|May|June|July|August|September|October|November|December';

    private const PAT_ISLAMIC_MONTHS = 'Muharram|Safar|Rabi al-awwal|Rabi al-thani|Jumada al-awwal|Jumada al-thani|Rajab|Shaban|Ramadan|Shawwal|Dhu al-Qidah|Dhu al-Hijjah';

    private const PAT_HEBREW_MONTHS = 'Nisan|Iyyar|Sivan|Tamuz|Av|Elul|Tishrei|Cheshvan|Kislev|Tevet|Shvat|AdarII|Adar';

    private const PAT_JALAALI_MONTHS = 'Farvardin|Ordibehesht|Khordad|Tir|Mordad|Shahrivar|Mehr|Aban|Azar|Dey|Bahman|Esfand';

    private const PAT_DIRECTION = 'before|after|next|previous|in';

    private const PAT_COUNTS = '(\d+)(?:st|nd|rd|th)?';

    private const PAT_COUNT_DAYS = '([-+]?\d{1,2}) ?(?:days?|d)?';

    private const PAT_TIMEZONE = ' in ([^\s]*|[+-]\d{2}:\d{2})';

    private const PAT_TYPE = 'public|bank|school|observance|optional';

    private const PAT_DAYS = '(?:[Ss]unday|[Mm]onday|[Tt]uesday|[Ww]ednesday|[Tt]hursday|[Ff]riday|[Ss]aturday|day)s?';

    /** @var array */
    public array $tokens = [];

    /** @var int */
    public int $error = 0;

    /** @var array */
    public array $setup = ['str' => '', 'rule' => ''];

    /** @var string[] */
    private array $fns;

    /**
     * Constructor.
     *
     * @param string[]|null $fns Value.
     */
    public function __construct(?array $fns = null)
    {
        $this->fns = $fns ?? [
            '_julian',
            '_date',
            '_easter',
            '_islamic',
            '_hebrew',
            '_jalaali',
            '_equinox',
            '_chineseSolar',
            '_chineseLunar',
            '_bengaliRevised',
            '_dateMonth',
            '_ruleDateIfThen',
            '_ruleWeekday',
            '_ruleYear',
            '_ruleDateDir',
            '_ruleIfHoliday',
            '_ruleBridge',
            '_ruleTime',
            '_ruleDuration',
            '_ruleModifier',
            '_ruleSameDay',
            '_ruleActiveFrom',
            '_ruleActiveTo',
        ];
    }

    /**
     * Rule behavior.
     *
     * @param string $rule Value.
     * @return array
     */
    public function parse(string $rule): array
    {
        $this->setup = ['str' => $rule, 'rule' => $rule];
        $this->error = 0;
        $this->tokens = [];
        $this->_tokenize($this->setup);
        $this->_reorder();

        return $this->tokens;
    }

    /**
     * Implementation note.
     *
     * @param array{str: string, rule: string} $o
     */
    protected function _tokenize(array &$o): void
    {
        $last = null;
        while ($o['str'] !== '') {
            foreach ($this->fns as $fn) {
                if ($this->$fn($o)) {
                    break;
                }
            }
            $this->_space($o);
            if ($last === $o['str']) {
                $this->error++;

                break;
            }
            $last = $o['str'];
        }
    }

    /**
     * dateDir
     *
     * dateDir: [dateDir2, dateDir1, fn] --> [fn, dateDir1, dateDir2]
     */
    protected function _reorder(): void
    {
        $tmp = [];
        $res = [];

        foreach ($this->tokens as $token) {
            if (isset($token['rule']) && $token['rule'] === 'dateDir') {
                $tmp[] = $token;
            } else {
                $res[] = $token;
                while ($tmp !== []) {
                    $res[] = array_pop($tmp);
                }
            }

            // Date handling.
            if (isset($res[0]['modifier'])) {
                while (count($res) > 1 && isset($res[0]['modifier'])) {
                    $res[] = array_shift($res);
                }
            }
        }

        $this->tokens = $res;
    }

    /**
     * Implementation note.
     *
     * @param array{str: string, rule: string} $o
     * @param string $cap0 Value.
     */
    protected function _shorten(array &$o, string $cap0): void
    {
        $o['str'] = substr($o['str'], strlen($cap0));
    }

    /**
     * Date handling.
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _date(array &$o): bool
    {
        if (preg_match('/^(?:0*(\d{1,4})-)?0?(\d{1,2})-0?(\d{1,2})/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $this->tokens[] = [
                'fn' => 'gregorian',
                'year' => $cap[1] !== '' ? (int) $cap[1] : null,
                'month' => (int) $cap[2],
                'day' => (int) $cap[3],
            ];

            return true;
        }

        return false;
    }

    /**
     * Date handling.
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _julian(array &$o): bool
    {
        $datePat = '(?:0*(\d{1,4})-)?0?(\d{1,2})-0?(\d{1,2})';
        if (preg_match('/^julian ' . $datePat . '/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $this->tokens[] = [
                'fn' => 'julian',
                'year' => $cap[1] !== '' ? (int) $cap[1] : null,
                'month' => (int) $cap[2],
                'day' => (int) $cap[3],
            ];

            return true;
        }

        return false;
    }

    /**
     * `easter [+/-N]` / `orthodox`
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _easter(array &$o): bool
    {
        if (preg_match('/^(easter|orthodox)(?: ' . self::PAT_COUNT_DAYS . ')?/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $this->tokens[] = [
                'fn' => 'easter',
                'type' => $cap[1],
                'offset' => isset($cap[2]) && $cap[2] !== '' ? (int) $cap[2] : 0,
            ];

            return true;
        }

        return false;
    }

    /**
     * Implementation note.
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _equinox(array &$o): bool
    {
        if (preg_match('/^([Mm]arch|[Jj]une|[Ss]eptember|[Dd]ecember) (?:equinox|solstice)(?:' . self::PAT_TIMEZONE . ')?/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $this->tokens[] = [
                'fn' => 'equinox',
                'season' => strtolower($cap[1]),
                'timezone' => isset($cap[2]) && $cap[2] !== '' ? $cap[2] : 'GMT',
            ];

            return true;
        }

        return false;
    }

    /**
     * Date handling.
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _hebrew(array &$o): bool
    {
        $months = self::PAT_HEBREW_MONTHS;
        if (preg_match('/^0?(\d{1,2}) (' . $months . ')(?: 0*(\d{1,}))?/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $monthMap = $this->buildMonthMap(self::HEBREW_MONTHS);
            // AdarII=13, Adar=12
            $monthMap['Adar'] = 12;
            $monthMap['AdarII'] = 13;
            $this->tokens[] = [
                'fn' => 'hebrew',
                'day' => (int) $cap[1],
                'month' => $monthMap[$cap[2]] ?? null,
                'year' => isset($cap[3]) && $cap[3] !== '' ? (int) $cap[3] : null,
            ];

            return true;
        }

        return false;
    }

    /**
     * Date handling.
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _islamic(array &$o): bool
    {
        $months = self::PAT_ISLAMIC_MONTHS;
        if (preg_match('/^0?(\d{1,2}) (' . $months . ')(?: 0*(\d{1,}))?/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $monthMap = $this->buildMonthMap(self::ISLAMIC_MONTHS);
            $this->tokens[] = [
                'fn' => 'islamic',
                'day' => (int) $cap[1],
                'month' => $monthMap[$cap[2]] ?? null,
                'year' => isset($cap[3]) && $cap[3] !== '' ? (int) $cap[3] : null,
            ];

            return true;
        }

        return false;
    }

    /**
     * Date handling.
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _jalaali(array &$o): bool
    {
        $months = self::PAT_JALAALI_MONTHS;
        if (preg_match('/^0?(\d{1,2}) (' . $months . ')(?: 0*(\d{1,}))?/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $monthMap = $this->buildMonthMap(self::JALAALI_MONTHS);
            $this->tokens[] = [
                'fn' => 'jalaali',
                'day' => (int) $cap[1],
                'month' => $monthMap[$cap[2]] ?? null,
                'year' => isset($cap[3]) && $cap[3] !== '' ? (int) $cap[3] : null,
            ];

            return true;
        }

        return false;
    }

    /**
     * Implementation note.
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _chineseSolar(array &$o): bool
    {
        if (preg_match('/^(chinese|korean|vietnamese) (?:(\d+)-(\d{1,2})-)?(\d{1,2})-(\d{1,2}) solarterm/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $this->tokens[] = [
                'fn' => $cap[1],
                'cycle' => $cap[2] !== '' ? (int) $cap[2] : null,
                'year' => $cap[3] !== '' ? (int) $cap[3] : null,
                'solarterm' => (int) $cap[4],
                'day' => (int) $cap[5],
                'timezone' => null,
            ];

            return true;
        }

        return false;
    }

    /**
     * Implementation note.
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _chineseLunar(array &$o): bool
    {
        if (preg_match('/^(chinese|korean|vietnamese) (?:(\d+)-(\d{1,2})-)?(\d{1,2})-([01])-(\d{1,2})/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $this->tokens[] = [
                'fn' => $cap[1],
                'cycle' => $cap[2] !== '' ? (int) $cap[2] : null,
                'year' => $cap[3] !== '' ? (int) $cap[3] : null,
                'month' => (int) $cap[4],
                'leapMonth' => (bool) (int) $cap[5],
                'day' => (int) $cap[6],
                'timezone' => null,
            ];

            return true;
        }

        return false;
    }

    /**
     * Implementation note.
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _bengaliRevised(array &$o): bool
    {
        if (preg_match('/^(bengali-revised) (?:-?0*(\d{1,4})-)?0?(\d{1,2})-0?(\d{1,2})/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $this->tokens[] = [
                'fn' => $cap[1],
                'year' => $cap[2] !== '' ? (int) $cap[2] : null,
                'month' => (int) $cap[3],
                'day' => (int) $cap[4],
            ];

            return true;
        }

        return false;
    }

    /**
     * `January` 1
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _dateMonth(array &$o): bool
    {
        $months = self::PAT_MONTHS;
        if (preg_match('/^(' . $months . ')/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $monthMap = $this->buildMonthMap(self::MONTHS);
            $this->tokens[] = [
                'fn' => 'gregorian',
                'day' => 1,
                'month' => $monthMap[$cap[1]] ?? null,
                'year' => null,
            ];

            return true;
        }

        return false;
    }

    /**
     * Implementation note.
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _space(array &$o): bool
    {
        if (preg_match('/^\s+/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);

            return true;
        }

        return false;
    }

    /**
     * `#N`
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _ruleSameDay(array &$o): bool
    {
        if (preg_match('/^#\d+/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);

            return true;
        }

        return false;
    }

    /**
     * `substitutes` / `and` / `if equal` / `then` / `if`
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _ruleModifier(array &$o): bool
    {
        if (preg_match('/^(substitutes|and|if equal|then|if)\b/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $this->tokens[] = ['modifier' => $cap[1]];

            return true;
        }

        return false;
    }

    /**
     * `HH:MM` / `THH:MM` / `THH`
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _ruleTime(array &$o): bool
    {
        if (preg_match('/^(?:T?0?(\d{1,2}):0?(\d{1,2})|T0?(\d{1,2}))/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $hour = isset($cap[1]) && $cap[1] !== '' ? (int) $cap[1] : 0;
            $minute = isset($cap[2]) && $cap[2] !== '' ? (int) $cap[2] : 0;
            // TT14 cap[3]
            if ($hour === 0 && isset($cap[3]) && $cap[3] !== '') {
                $hour = (int) $cap[3];
            }
            $this->tokens[] = [
                'rule' => 'time',
                'hour' => $hour,
                'minute' => $minute,
            ];

            return true;
        }

        return false;
    }

    /**
     * ISO 8601 `P1D` / `PT2H` / `P1DT2H30M`
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _ruleDuration(array &$o): bool
    {
        if (preg_match('/^P(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?)?/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $days = isset($cap[1]) && $cap[1] !== '' ? (int) $cap[1] : 0;
            $hours = isset($cap[2]) && $cap[2] !== '' ? (int) $cap[2] : 0;
            $minutes = isset($cap[3]) && $cap[3] !== '' ? (int) $cap[3] : 0;
            $this->tokens[] = [
                'rule' => 'duration',
                'duration' => ($days * 24) + $hours + ($minutes / 60),
            ];

            return true;
        }

        return false;
    }

    /**
     * Rule behavior.
     *
     * time / duration
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _ruleDateIfThen(array &$o): bool
    {
        $wd = self::PAT_WEEKDAYS;
        $dir = self::PAT_DIRECTION;
        $days = self::PAT_DAYS;
        $pattern = '/^if ((?:(?:' . $wd . ')(?:,\s?))*(?:' . $wd . ')) then (?:(' . $dir . ') (' . $days . '))?/';

        if (preg_match($pattern, $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $ifList = array_map(
                fn (string $w) => $this->lowerCaseWeekday(trim($w)),
                preg_split('/,\s?/', $cap[1])
            );
            $token = [
                'rule' => 'dateIfThen',
                'if' => $ifList,
                'direction' => isset($cap[2]) && $cap[2] !== '' ? $cap[2] : null,
                'then' => isset($cap[3]) && $cap[3] !== '' ? $this->lowerCaseWeekday($cap[3]) : null,
            ];

            // time / duration
            $sub = new Parser(['_ruleTime', '_ruleDuration']);
            $sub->parse($o['str']);
            if ($sub->tokens !== []) {
                $token['rules'] = $sub->tokens;
            }
            $o['str'] = ' ' . $sub->setup['str'];

            $this->tokens[] = $token;

            return true;
        }

        return false;
    }

    /**
     * Rule behavior.
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _ruleWeekday(array &$o): bool
    {
        $wd = self::PAT_WEEKDAYS;
        $pattern = '/^(not )?on ((?:(?:' . $wd . ')(?:,\s?))*(?:' . $wd . '))/';

        if (preg_match($pattern, $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $ifList = array_map(
                fn (string $w) => $this->lowerCaseWeekday(trim($w)),
                preg_split('/,\s?/', $cap[2])
            );
            $this->tokens[] = [
                'rule' => 'weekday',
                'not' => $cap[1] !== '',
                'if' => $ifList,
            ];

            return true;
        }

        return false;
    }

    /**
     * Rule behavior.
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _ruleDateDir(array &$o): bool
    {
        $days = self::PAT_DAYS;
        $dir = self::PAT_DIRECTION;
        $pattern = '/^(?:(\d+)(?:st|nd|rd|th)? )?(' . $days . ') (' . $dir . ')/';

        if (preg_match($pattern, $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $direction = $cap[3];
            if ($direction === 'in') {
                $direction = 'after';
            }
            $this->tokens[] = [
                'rule' => 'dateDir',
                'count' => isset($cap[1]) && $cap[1] !== '' ? (int) $cap[1] : 1,
                'weekday' => $this->lowerCaseWeekday(rtrim($cap[2], 's')),
                'direction' => $direction,
            ];

            return true;
        }

        return false;
    }

    /**
     * Rule behavior.
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _ruleYear(array &$o): bool
    {
        if (preg_match('/^(?:in (even|odd|leap|non-leap) years|every (\d+) years? since 0*(\d{1,4}))/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $this->tokens[] = [
                'rule' => 'year',
                'cardinality' => isset($cap[1]) && $cap[1] !== '' ? $cap[1] : null,
                'every' => isset($cap[2]) && $cap[2] !== '' ? (int) $cap[2] : null,
                'since' => isset($cap[3]) && $cap[3] !== '' ? (int) $cap[3] : null,
            ];

            return true;
        }

        return false;
    }

    /**
     * `if is [type] holiday then [Nth] [direction day] [omit weekdays]`
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _ruleIfHoliday(array &$o): bool
    {
        $type = self::PAT_TYPE;
        $counts = self::PAT_COUNTS;
        $dir = self::PAT_DIRECTION;
        $days = self::PAT_DAYS;
        $wd = self::PAT_WEEKDAYS;
        $pattern = '/^if is (?:(' . $type . ') )?holiday then (?:' . $counts . ' )?(?:(' . $dir . ') (' . $days . '))?(?:' . ' omit ((?:(?:' . $wd . ')(?:,\s?)*)*))?/';

        if (preg_match($pattern, $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $omitStr = $cap[5] ?? '';
            $omitParts = array_filter(
                preg_split('/,\s?/', $omitStr),
                static fn (string $w) => trim($w) !== ''
            );
            $omit = array_values(array_filter(
                array_map(
                    fn (string $w) => $this->lowerCaseWeekdayWithoutDay(trim($w)),
                    $omitParts
                ),
                static fn ($v) => $v !== null
            ));
            $this->tokens[] = [
                'rule' => 'ruleIfHoliday',
                'type' => isset($cap[1]) && $cap[1] !== '' ? $cap[1] : null,
                'count' => isset($cap[2]) && $cap[2] !== '' ? (int) $cap[2] : 1,
                'direction' => isset($cap[3]) && $cap[3] !== '' ? $cap[3] : null,
                'weekday' => isset($cap[4]) && $cap[4] !== '' ? $this->lowerCaseWeekday(rtrim($cap[4], 's')) : null,
                'omit' => $omit,
            ];

            return true;
        }

        return false;
    }

    /**
     * Rule behavior.
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _ruleBridge(array &$o): bool
    {
        $type = self::PAT_TYPE;
        if (preg_match('/^is (?:(' . $type . ') )?holiday/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $this->tokens[] = [
                'rule' => 'bridge',
                'type' => isset($cap[1]) && $cap[1] !== '' ? $cap[1] : null,
            ];

            return true;
        }

        return false;
    }

    /**
     * Active-period handling.
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _ruleActiveFrom(array &$o): bool
    {
        if (preg_match('/^since (0*\d{1,4})(?:-0*(\d{1,2})(?:-0*(\d{1,2})|)|)(?:\s+and|)/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $this->tokens[] = [
                'rule' => 'activeFrom',
                'year' => (int) $cap[1],
                'month' => isset($cap[2]) && $cap[2] !== '' ? (int) $cap[2] : 1,
                'day' => isset($cap[3]) && $cap[3] !== '' ? (int) $cap[3] : 1,
            ];

            return true;
        }

        return false;
    }

    /**
     * Active-period handling.
     *
     * @param array{str: string, rule: string} $o
     * @return bool Result value.
     */
    protected function _ruleActiveTo(array &$o): bool
    {
        if (preg_match('/^prior to (0*\d{1,4})(?:-0*(\d{1,2})(?:-0*(\d{1,2})|)|)/', $o['str'], $cap)) {
            $this->_shorten($o, $cap[0]);
            $this->tokens[] = [
                'rule' => 'activeTo',
                'year' => (int) $cap[1],
                'month' => isset($cap[2]) && $cap[2] !== '' ? (int) $cap[2] : 1,
                'day' => isset($cap[3]) && $cap[3] !== '' ? (int) $cap[3] : 1,
            ];

            return true;
        }

        return false;
    }

    /**
     * Return the expected value.
     *
     * @param string $weekday Value.
     * @return string Result value.
     */
    private function lowerCaseWeekday(string $weekday): string
    {
        foreach (self::WEEKDAYS as $w) {
            if (strcasecmp($weekday, $w) === 0) {
                return strtolower($w);
            }
        }

        return $weekday;
    }

    /**
     * Return the expected value.
     *
     * @param string $weekday Value.
     * @return string|null Result value.
     */
    private function lowerCaseWeekdayWithoutDay(string $weekday): ?string
    {
        if ($weekday === 'day') {
            return null;
        }

        return $this->lowerCaseWeekday($weekday);
    }

    /**
     * `name => index` 1
     *
     * @param string[] $months Value.
     * @return array<string, Result value.
     */
    private function buildMonthMap(array $months): array
    {
        $map = [];
        foreach ($months as $i => $m) {
            $map[$m] = $i + 1;
        }

        return $map;
    }
}
