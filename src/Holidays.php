<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use RuntimeException;
use Suzunone\DateHolidays\Parsers\Data;
use TypeError;
use Suzunone\DateHolidays\Internal\DateFn;

/**
 * Holiday behavior.
 * JavaScript date-holidays
 *
 *
 * @example
 * ```php
 * $hd = new Holidays('US');
 * $holidays = $hd->getHolidays(2024);
 * $isHoliday = $hd->isHoliday(new \DateTime('2024-12-25'));
 * ```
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
class Holidays
{
    /** @var string[] */
    private const TYPES = ['observance', 'optional', 'school', 'bank', 'public'];

    /** @var array<string, */
    private array $holidays = [];

    /** @var string[] */
    private array $languages = [];

    /** @var string|null */
    private ?string $timezone = null;

    /** @var string[] */
    private array $types = self::TYPES;

    /** @var Data|null */
    private ?Data $data = null;

    /** @var array<string,|null */
    private ?array $conf = null;

    /**
     * Constructor.
     *
     * @param string|array|null $country Country code or split-name array.
     * @param string|null $state State code.
     * @param string|null $region Region code.
     * @param array{
     *     languages?: string|string[],
     *     timezone?: string,
     *     types?: string[],
     *     dataDir?: string
     * } $opts
     * @throws \Exception
     */
    public function __construct(
        string|array|null $country = null,
        ?string $state = null,
        ?string $region = null,
        array $opts = []
    ) {
        $this->init($country, $state, $region, $opts);
    }

    /**
     * Holiday behavior.
     *
     * @param string|array|null $country Country code or split-name array.
     * @param string|null $state State code.
     * @param string|null $region Region code.
     * @param array<string, mixed> $opts
     * @return bool Result value.
     * @throws \Exception
     */
    public function init(
        string|array|null $country = null,
        ?string $state = null,
        ?string $region = null,
        array $opts = []
    ): bool {
        // country
        if (is_array($country) && isset($country['country'])) {
            $opts = array_merge($opts, array_diff_key($country, ['country' => 1, 'state' => 1, 'region' => 1]));
            $state = $country['state'] ?? null;
            $region = $country['region'] ?? null;
            $country = $country['country'];
        }

        // Reset state.
        $this->holidays = [];
        $this->types = $opts['types'] ?? self::TYPES;
        $this->setLanguages();

        // Load data.
        if (isset($opts['dataDir'])) {
            // Load data.
            $rawData = Data::loadFromDirectory($opts['dataDir']);
        } else {
            $rawData = $this->loadData();
        }

        // Data
        $this->conf = Data::splitName($country, $state, $region);
        $this->data = new Data($rawData->getData(), $country, $state, $region);

        // Implementation note.
        if ($opts['languages'] ?? null) {
            $this->setLanguages($opts['languages']);
        } else {
            $this->setLanguages($this->data->getLanguages());
        }

        $holidayRules = $this->data->getRules();

        if ($holidayRules) {
            $this->timezone = $opts['timezone'] ?? ($this->data->getTimezones()[0] ?? null);

            foreach ($holidayRules as $rule => $ruleOpts) {
                $this->setHoliday($rule, $ruleOpts);
            }

            return true;
        }

        return false;
    }

    /**
     * Rule behavior.
     *
     * @param string $rule Value.
     * Rule behavior.
     * @return bool Result value.
     * @throws \Exception
     */
    public function setHoliday(string $rule, array|string|false $opts = []): bool
    {
        if ($opts === false) {
            if (isset($this->holidays[$rule])) {
                $this->holidays[$rule] = false;

                return true;
            }

            return false;
        }

        if (!$opts || is_string($opts)) {
            $name = $opts ?: $rule;
            $lang = $this->getLanguages()[0] ?? 'en';
            $opts = ['type' => 'public', 'name' => [$lang => $name]];
        }

        // Date handling.
        if (!empty($opts['active'])) {
            if (!is_array($opts['active'])) {
                throw new TypeError('.active is not of type Array: ' . $rule);
            }

            $opts['active'] = array_map(function ($a) use ($rule) {
                $from = isset($a['from']) ? $this->toDateTimeImmutable($a['from']) : null;
                $to = isset($a['to']) ? $this->toDateTimeImmutable($a['to']) : null;

                if ($from === null && $to === null) {
                    throw new TypeError('.active needs .from or .to property: ' . $rule);
                }

                return ['from' => $from, 'to' => $to];
            }, $opts['active']);
        }

        // Active-period handling.
        $type = $opts['type'] ?? 'public';

        if (!in_array($type, $this->types, true)) {
            return false;
        }

        $this->holidays[$rule] = $opts;

        $fn = new DateFn($rule, $this->holidays);

        if ($fn->ok) {
            $this->holidays[$rule]['fn'] = $fn;

            return true;
        }

        error_log('could not parse rule: ' . $rule);

        return false;
    }

    /**
     * Holiday behavior.
     *
     * Date handling.
     * Rule behavior.
     * Deduplication behavior.
     *
     * date "YYYY-MM-DD HH:MM:SS" UTC / " -0600"
     * Timezone handling.
     *
     * @param int|string|\DateTimeInterface|null $year Target Gregorian year.
     * @param string|null $language Value.
     * @return array
     * @throws \Exception
     */
    public function getHolidays(int|string|DateTimeInterface|null $year = null, ?string $language = null): array
    {
        $year = $this->toYear($year);

        $langs = $this->getLanguages();

        if ($language) {
            array_unshift($langs, $language);
        }

        $filterMap = [];
        $arr = [];

        foreach ($this->holidays as $rule => $ruleData) {
            if (is_array($ruleData) && isset($ruleData['fn'])) {
                foreach ($this->dateByRule($year, $rule) as $o) {
                    $arr[] = array_merge($this->translate($o, $langs), ['rule' => $rule]);
                }
            }
        }

        // Rule behavior.
        usort($arr, function ($a, $b) {
            $startCmp = $a['start'] <=> $b['start'];

            if ($startCmp !== 0) {
                return $startCmp;
            }

            $typeCmp = array_search($b['type'], $this->types, true) - array_search($a['type'], $this->types, true);

            if ($typeCmp !== 0) {
                return (int) $typeCmp;
            }

            $aSubst = preg_match('/substitutes|and if/', (string) ($a['rule'] ?? '')) ? 1 : 0;
            $bSubst = preg_match('/substitutes|and if/', (string) ($b['rule'] ?? '')) ? 1 : 0;

            if ($aSubst !== $bSubst) {
                return $aSubst - $bSubst;
            }

            return strlen((string) ($a['rule'] ?? '')) - strlen((string) ($b['rule'] ?? ''));
        });

        // Deduplication behavior.
        $result = [];

        foreach ($arr as $item) {
            $hash = $item['name'] . '|' . $item['start']->getTimestamp();

            if (!isset($filterMap[$hash])) {
                $filterMap[$hash] = true;
                $result[] = $item;
            }
        }

        return $result;
    }

    /**
     * Holiday behavior.
     *
     * Timezone handling.
     * Holiday behavior.
     *
     * @param \DateTimeInterface|string|null $date Value.
     * @return array|false value.
     * @throws \DateInvalidTimeZoneException
     * @throws \Exception
     */
    public function isHoliday(DateTimeInterface|string|null $date = null): array|false
    {
        if ($date instanceof DateTimeInterface) {
            $date = new DateTimeImmutable($date->format('c'));
        } elseif (is_string($date)) {
            $date = new DateTimeImmutable($date);
        } else {
            $date = new DateTimeImmutable();
        }

        // Timezone handling.
        if ($this->timezone) {
            $localDate = $date->setTimezone(new DateTimeZone($this->timezone));
        } else {
            $localDate = $date;
        }

        $year = (int) $localDate->format('Y');
        $days = [];

        foreach ($this->holidays as $rule => $ruleData) {
            if (!is_array($ruleData) || !isset($ruleData['fn'])) {
                continue;
            }

            foreach ($this->dateByRule($year, $rule) as $holidayDate) {
                if ($holidayDate && $date >= $holidayDate['start'] && $date < $holidayDate['end']) {
                    $days[] = $this->translate($holidayDate);
                }
            }
        }

        return $days ?: false;
    }

    /**
     * Rule behavior.
     *
     * Rule behavior.
     * @return bool Result value.
     * @throws \Exception
     */
    public function setRule(HolidayRule|array $holidayRule): bool
    {
        if ($holidayRule instanceof HolidayRule) {
            $arr = (array) $holidayRule;
        } else {
            $arr = $holidayRule;
        }

        $rule = $arr['rule'] ?? '';
        unset($arr['rule']);

        return $this->setHoliday($rule, $arr);
    }

    /**
     * Rule behavior.
     *
     * @param string $rule Value.
     * @return bool Result value.
     * @throws \Exception
     */
    public function unsetRule(string $rule): bool
    {
        return $this->setHoliday($rule, false);
    }

    /**
     * Rule behavior.
     *
     * @return HolidayRule[]
     */
    public function getRules(): array
    {
        $result = [];

        foreach ($this->holidays as $ruleStr => $obj) {
            if (is_array($obj)) {
                $result[] = new HolidayRule(array_merge($obj, ['rule' => $ruleStr]));
            }
        }

        return $result;
    }

    /**
     * Rule behavior.
     *
     * @param string $rule Value.
     * @return HolidayRule|null Result value.
     */
    public function getRule(string $rule): ?HolidayRule
    {
        if (isset($this->holidays[$rule]) && is_array($this->holidays[$rule])) {
            return new HolidayRule(array_merge($this->holidays[$rule], ['rule' => $rule]));
        }

        return null;
    }

    /**
     * Implementation note.
     *
     * @param string|null $country Country code or split-name array.
     * @param string|null $state State code.
     * @param string|null $lang ISO 639-1 language code.
     * @return array<string, string>
     */
    public function query(?string $country = null, ?string $state = null, ?string $lang = null): array
    {
        $o = Data::splitName($country, $state);

        if (!$o || !($o['country'] ?? null)) {
            return $this->getCountries($lang);
        }
        if (!($o['state'] ?? null)) {
            return $this->getStates($o['country'], $lang);
        }

        return $this->getRegions($o['country'], $o['state'], $lang);
    }

    /**
     * Return the expected value.
     *
     * @param string|null $lang ISO 639-1 language code.
     * @return array<string, string>
     */
    public function getCountries(?string $lang = null): array
    {
        return $this->data?->getCountries($lang) ?? [];
    }

    /**
     * Return the expected value.
     *
     * @param string $country Country code or split-name array.
     * @param string|null $lang ISO 639-1 language code.
     * @return array<string, string>
     */
    public function getStates(string $country, ?string $lang = null): array
    {
        return $this->data?->getStates($country, $lang) ?? [];
    }

    /**
     * Return the expected value.
     *
     * @param string $country Country code or split-name array.
     * @param string $state State code.
     * @param string|null $lang ISO 639-1 language code.
     * @return array<string, string>
     */
    public function getRegions(string $country, string $state, ?string $lang = null): array
    {
        return $this->data?->getRegions($country, $state, $lang) ?? [];
    }

    /**
     * Timezone handling.
     *
     * @param string|null $timezone Timezone.
     */
    public function setTimezone(?string $timezone): void
    {
        $this->timezone = $timezone;
    }

    /**
     * Timezone handling.
     *
     * @return string[]
     */
    public function getTimezones(): array
    {
        return $this->data?->getTimezones() ?? [];
    }

    /**
     * ISO 639-1
     *
     * @param string|string[]|null $language Value.
     * @return string[] Result value.
     */
    public function setLanguages(array|string|null $language = null): array
    {
        if (is_string($language)) {
            $language = [$language];
        }

        $langs = array_merge(
            $language ?? [],
            ($this->conf && $this->data ? $this->data->getLanguages() : []),
            ['en']
        );

        // Deduplication behavior.
        $seen = [];
        $this->languages = array_values(array_filter($langs, static function ($l) use (&$seen) {
            if (!$l || isset($seen[$l])) {
                return false;
            }
            $seen[$l] = true;

            return true;
        }));

        return $this->languages;
    }

    /**
     * Fetch the expected value.
     *
     * @return string[]
     */
    public function getLanguages(): array
    {
        return $this->languages;
    }

    /**
     * Fetch the expected value.
     *
     * @return string|null Result value.
     */
    public function getDayOff(): ?string
    {
        if ($this->conf) {
            return $this->data?->getDayOff();
        }

        return null;
    }

    // =========================================================================
    // Implementation note.
    // =========================================================================

    /**
     * Rule behavior.
     *
     * @param int $year Target Gregorian year.
     * @param string $rule Value.
     * @return array
     * @throws \Exception
     */
    private function dateByRule(int $year, string $rule): array
    {
        $ruleData = $this->holidays[$rule] ?? null;

        if (!is_array($ruleData) || !isset($ruleData['fn'])) {
            return [];
        }

        /** @var DateFn $fn */
        $fn = $ruleData['fn'];
        $active = $ruleData['active'] ?? null;
        $dates = $fn->inYear($year)->get($this->timezone);

        // Date handling.
        if (!empty($active)) {
            $dates = array_filter($dates, static function ($date) use ($active) {
                $dateObj = $date['start'];
                $activeDate = false;

                foreach ($active as $range) {
                    $from = $range['from'] ?? null;
                    $to = $range['to'] ?? null;

                    if ($from !== null && $to !== null) {
                        if ($from <= $dateObj && $dateObj < $to) {
                            $activeDate = true;

                            break;
                        }
                    } elseif ($from !== null) {
                        if ($from <= $dateObj) {
                            $activeDate = true;

                            break;
                        }
                    } elseif ($to !== null) {
                        if ($dateObj < $to) {
                            $activeDate = true;

                            break;
                        }
                    }
                }

                return $activeDate;
            });
            $dates = array_values($dates);
        }

        return array_map(static function ($date) use ($ruleData) {
            $mergedDate = array_merge(
                $date,
                array_diff_key($ruleData, array_flip(['fn', 'enable', 'disable', 'substitute', 'active']))
            );

            if (($ruleData['substitute'] ?? false) && ($date['substitute'] ?? false)) {
                $mergedDate['substitute'] = true;
            } elseif (!($ruleData['substitute'] ?? false)) {
                unset($mergedDate['substitute']);
            }

            return $mergedDate;
        }, $dates);
    }

    /**
     * Holiday behavior.
     *
     * Holiday behavior.
     * @param string[] $langs Value.
     * @return array<string, Result value.
     */
    private function translate(array $o, array $langs = []): array
    {
        if (!empty($o['name']) && is_array($o['name'])) {
            $langs = $langs ?: $this->getLanguages();

            foreach ($langs as $lang) {
                if (!empty($o['name'][$lang])) {
                    $name = $o['name'][$lang];

                    if (!empty($o['substitute'])) {
                        $subst = $this->data?->getSubstituteNames() ?? [];

                        foreach ($langs as $l) {
                            if (!empty($subst[$l])) {
                                $name .= ' (' . $subst[$l] . ')';

                                break;
                            }
                        }
                    }

                    $o['name'] = $name;

                    break;
                }
            }

            // Implementation note.
            if (is_array($o['name'])) {
                $o['name'] = reset($o['name']) ?: '';
            }
        }

        return $o;
    }

    /**
     * Convert the value.
     *
     * @param int|string|\DateTimeInterface|null $year Target Gregorian year.
     * @return int Result value.
     */
    private function toYear(int|string|DateTimeInterface|null $year): int
    {
        if ($year === null) {
            return (int) date('Y');
        }

        if ($year instanceof DateTimeInterface) {
            return (int) $year->format('Y');
        }

        return (int) $year;
    }

    /**
     * int string \DateTimeImmutable
     *
     * Return the expected value.
     * : 2018 -> 2018-01-01 UTC9999 Unix
     * string : \DateTimeImmutable ISO 8601
     *
     * @param int|string $value Value.
     * @return \DateTimeImmutable
     * @throws \Exception
     */
    private function toDateTimeImmutable(int|string $value): DateTimeImmutable
    {
        if (is_int($value)) {
            // 4: 2018 -> 2018-01-01Unix
            if ($value <= 9999) {
                return new DateTimeImmutable($value . '-01-01');
            }

            return new DateTimeImmutable('@' . $value);
        }

        return new DateTimeImmutable($value);
    }

    /**
     * Load data.
     *
     * Return the expected value.
     * Load data.
     *
     * @return \Suzunone\DateHolidays\Parsers\Data
     * @throws \RuntimeException When the operation fails.
     */
    private function loadData(): Data
    {
        $base = dirname(__DIR__);

        // : PHP
        $phpFile = $base . '/data/php/holidays.php';
        if ($this->fileExists($phpFile)) {
            return Data::loadFromPhpFile($phpFile);
        }

        // Fallback behavior.
        $yamlDir = $base . '/data/yaml';
        if ($this->isDir($yamlDir)) {
            return Data::loadFromDirectory($yamlDir);
        }

        throw new RuntimeException(
            'Could not locate holiday data. Run `php bin/build-data.php` to build the data file, ' .
            'or pass opts["dataDir"] explicitly.'
        );
    }

    /**
     * Holidays tests.
     *
     * @param string $path Key path.
     * @return bool
     */
    protected function fileExists(string $path): bool
    {
        return file_exists($path);
    }

    /**
     * Holidays tests.
     *
     * @param string $path Key path.
     * @return bool
     */
    protected function isDir(string $path): bool
    {
        return is_dir($path);
    }
}
