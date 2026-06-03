<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays\Parsers;

use RuntimeException;

/**
 * Holiday behavior.
 *
 * date-holidays-parser (JavaScript) Data.js PHP 8.2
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
class Data
{
    /** @var array */
    private array $opts;

    /**
     * Constructor.
     *
     * @param array $data Data array.
     * @param string|array|null $country Country code or split-name array.
     * @param string|null $state State code.
     * @param string|null $region Region code.
     */
    public function __construct(
        private array $data = [],
        string|array|null $country = null,
        ?string $state = null,
        ?string $region = null,
    ) {
        $this->opts = self::splitName($country, $state, $region) ?? [];
    }

    /**
     * Load data.
     *
     * @param string $dir Directory path.
     * @param YamlLoader|null $loader YAML loader.
     * @return self
     */
    public static function loadFromDirectory(string $dir, ?YamlLoader $loader = null): self
    {
        $loader ??= new YamlLoader();

        $data = ['holidays' => [], 'names' => []];

        // Load data.
        $namesFile = rtrim($dir, '/') . '/names.yaml';
        if (file_exists($namesFile)) {
            $parsed = $loader->parseFile($namesFile);
            $data['names'] = $parsed['names'] ?? [];
        }

        // Load data.
        $files = $loader->glob(rtrim($dir, '/') . '/countries/*.yaml');
        foreach ($files as $file) {
            $parsed = $loader->parseFile($file);
            if (isset($parsed['holidays'])) {
                foreach ($parsed['holidays'] as $code => $value) {
                    $data['holidays'][(string) $code] = $value;
                }
            }
        }

        return new self($data);
    }

    /**
     * Load data.
     *
     * bin/build-data.php data/php/holidays.php require
     * Return the expected value.
     *
     * @param string $phpFile Built PHP file path.
     * @return self
     * @throws \RuntimeException When the operation fails.
     */
    public static function loadFromPhpFile(string $phpFile): self
    {
        if (!file_exists($phpFile)) {
            throw new RuntimeException("Built data file not found: $phpFile");
        }

        $data = require $phpFile;

        if (!is_array($data) || !isset($data['holidays'])) {
            throw new RuntimeException("Invalid built data file: $phpFile");
        }

        return new self($data);
    }

    /**
     * Load data.
     *
     * `holidays` `names`
     * Data
     * Rule behavior.
     *
     * @return array{holidays: array, names: array}
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * Return the expected value.
     *
     * @param string|null $lang ISO 639-1 language code.
     * @return array
     */
    public function getCountries(?string $lang = null): array
    {
        $result = [];
        $countries = $this->data['holidays'] ?? [];
        foreach ($countries as $code => $country) {
            $result[(string) $code] = $this->resolveName($countries, (string) $code, $lang, ['country' => (string) $code]);
        }

        return $result;
    }

    /**
     * Return the expected value.
     *
     * @param string|array $country Country code or split-name array.
     * @param string|null $lang ISO 639-1 language code.
     * @return array|null value.
     */
    public function getStates(string|array $country, ?string $lang = null): ?array
    {
        $opts = array_merge([], self::splitName($country) ?? []);
        $countryCode = $opts['country'] ?? '';
        $states = $this->get($this->data, ['holidays', $countryCode, 'states'])
            ?? $this->get($this->data, ['holidays', $countryCode, 'regions']);

        if ($states === null) {
            return null;
        }

        $result = [];
        foreach ($states as $code => $state) {
            $opts['state'] = (string) $code;
            $result[(string) $code] = $this->resolveName($states, (string) $code, $lang, $opts);
        }

        return $result;
    }

    /**
     * Return the expected value.
     *
     * @param string|array $country Country code or split-name array.
     * @param string $state State code.
     * @param string|null $lang ISO 639-1 language code.
     * @return array|null value.
     */
    public function getRegions(string|array $country, string $state, ?string $lang = null): ?array
    {
        $opts = array_merge([], self::splitName($country, $state) ?? []);
        $countryCode = $opts['country'] ?? '';
        $stateCode = $opts['state'] ?? '';
        $regions = $this->get($this->data, ['holidays', $countryCode, 'states', $stateCode, 'regions']);

        if ($regions === null) {
            return null;
        }

        $result = [];
        foreach ($regions as $code => $region) {
            $opts['region'] = (string) $code;
            $result[(string) $code] = $this->resolveName($regions, (string) $code, $lang, $opts);
        }

        return $result;
    }

    /**
     * Rule behavior.
     *
     * @param string|array|null $country Country code or split-name array.
     * @param string|null $state State code.
     * @param string|null $region Region code.
     * @return array
     */
    public function getRules(
        string|array|null $country = null,
        ?string $state = null,
        ?string $region = null,
    ): array {
        $rules = [];
        $opts = self::splitName($country, $state, $region) ?? $this->opts;

        if (empty($opts['country'])) {
            return $rules;
        }

        $countryCode = strtoupper((string) $opts['country']);
        $stateCode = $opts['state'] ?? null;
        $regionCode = $opts['region'] ?? null;

        $tmp = $this->get($this->data, ['holidays', $countryCode]);
        if ($tmp === null) {
            return $rules;
        }

        $this->assignDays($rules, $tmp);

        if ($stateCode !== null) {
            // Zero-padding behavior.
            $stateTmp = $this->get($tmp, ['states', $stateCode])
                ?? $this->get($tmp, ['regions', $stateCode]);
            if ($stateTmp === null && ctype_digit($stateCode)) {
                $paddedState = str_pad((string) $stateCode, 2, '0', STR_PAD_LEFT);
                $stateTmp = $this->get($tmp, ['states', $paddedState])
                    ?? $this->get($tmp, ['regions', $paddedState]);
            }

            if ($stateTmp !== null) {
                $this->assignDays($rules, $stateTmp);
                if ($regionCode !== null) {
                    $regionTmp = $this->get($stateTmp, ['regions', $regionCode]);
                    if ($regionTmp === null && ctype_digit($regionCode)) {
                        $paddedRegion = str_pad((string) $regionCode, 4, '0', STR_PAD_LEFT);
                        $regionTmp = $this->get($stateTmp, ['regions', $paddedRegion]);
                    }

                    if ($regionTmp !== null) {
                        $this->assignDays($rules, $regionTmp);
                    }
                }
            }
        }

        // `_name`
        foreach ($rules as $key => $rule) {
            $name = $rule['_name'] ?? null;
            if ($name !== null && isset($this->data['names'][$name])) {
                unset($rules[$key]['_name']);
                $rules[$key] = $this->mergeRecursiveDistinct($this->data['names'][$name], $rules[$key]);
            }
        }

        return $rules;
    }

    /**
     * Return the expected value.
     *
     * @param array<string, string> $opts
     * @return string[] Result value.
     */
    public function getLanguages(array $opts = []): array
    {
        $effectiveOpts = $opts !== [] ? $opts : $this->opts;

        return $this->getValue('langs', $effectiveOpts) ?? [];
    }

    /**
     * Return the expected value.
     *
     * @return string|null Result value.
     */
    public function getDayOff(): ?string
    {
        return $this->getValue('dayoff');
    }

    /**
     * Timezone handling.
     *
     * @return string[] Result value.
     */
    public function getTimezones(): array
    {
        return $this->getValue('zones') ?? [];
    }

    /**
     * Holiday behavior.
     *
     * @return array|null value.
     */
    public function getSubstituteNames(): ?array
    {
        return $this->get($this->data, ['names', 'substitutes', 'name']);
    }

    /**
     * `AT.b` / `AT-b`
     *
     * @param string|array|null $country Country code or split-name array.
     * @param string|null $state State code.
     * @param string|null $region Region code.
     * @return array{country: string, state?: string, region?: string}|null
     */
    public static function splitName(
        string|array|null $country,
        ?string $state = null,
        ?string $region = null,
    ): ?array {
        if (is_array($country) && isset($country['country'])) {
            return self::toUpperCase($country);
        }

        if (is_string($country)) {
            $parts = preg_split('/[.\-]/', $country);
            $o = [
                'country' => array_shift($parts) ?? '',
                'state' => array_shift($parts) ?? $state,
                'region' => array_shift($parts) ?? $region,
            ];

            return self::toUpperCase(array_filter($o, static fn ($v) => $v !== null));
        }

        return null;
    }

    /**
     * Return the expected value.
     *
     * @param string $lang ISO 639-1 language code.
     * @return string Result value.
     */
    public static function majorLang(string $lang): string
    {
        return explode('-', $lang)[0];
    }

    /**
     * Fetch the expected value.
     *
     * @param array $data Data array.
     * @param string[] $path Key path.
     * @return mixed Result value.
     */
    private function get(array $data, array $path): mixed
    {
        $current = $data;
        foreach ($path as $key) {
            if (!is_array($current) || !array_key_exists($key, $current)) {
                return null;
            }
            $current = $current[$key];
        }

        return $current;
    }

    /**
     * Return the expected value.
     *
     * @param string $key Key.
     * @param array<string, string> $opts
     * @return mixed Result value.
     */
    private function getValue(string $key, array $opts = []): mixed
    {
        $effectiveOpts = $opts !== [] ? $opts : $this->opts;
        $country = $effectiveOpts['country'] ?? '';
        $state = $effectiveOpts['state'] ?? null;
        $region = $effectiveOpts['region'] ?? null;

        if ($state !== null && $region !== null) {
            $v = $this->get($this->data, ['holidays', $country, 'states', $state, 'regions', $region, $key]);
            if ($v !== null) {
                return $v;
            }
        }

        if ($state !== null) {
            $v = $this->get($this->data, ['holidays', $country, 'states', $state, $key]);
            if ($v !== null) {
                return $v;
            }
        }

        return $this->get($this->data, ['holidays', $country, $key]);
    }

    /**
     * Fetch the expected value.
     *
     * @param array $obj Source array.
     * @param string $key Key.
     * @param string|null $lang ISO 639-1 language code.
     * @param array<string, string> $opts
     * @return string Result value.
     */
    private function resolveName(array $obj, string $key, ?string $lang, array $opts): string
    {
        $entry = $obj[$key] ?? [];
        $names = $entry['names'] ?? ($entry['name'] ?? []);

        if (is_string($names)) {
            return $names;
        }

        $langs = $this->getLanguages($opts);
        $effectiveLang = $lang ?? ($langs[0] ?? (is_array($names) ? array_key_first($names) : null));
        $majorLang = $effectiveLang !== null ? self::majorLang($effectiveLang) : null;

        if (is_array($names)) {
            if ($effectiveLang !== null && isset($names[$effectiveLang])) {
                return (string) $names[$effectiveLang];
            }
            if ($majorLang !== null && isset($names[$majorLang])) {
                return (string) $names[$majorLang];
            }
            $first = reset($names);

            return $first !== false ? (string) $first : '';
        }

        return '';
    }

    /**
     * Holiday behavior.
     *
     * @param array<string, array> $out
     * @param array $obj Source array.
     */
    private function assignDays(array &$out, array $obj): void
    {
        $days = [];

        if (isset($obj['_days'])) {
            $path = array_merge(['holidays'], (array) $obj['_days'], ['days']);
            $ref = $this->get($this->data, $path);
            if ($ref === null) {
                throw new RuntimeException('unknown path for _days: ' . implode('.', $path));
            }
            $days = (array) $ref;
        }

        if (isset($obj['days'])) {
            $days = array_merge($days, (array) $obj['days']);
        }

        foreach ($days as $p => $val) {
            if ($val === false) {
                unset($out[(string) $p]);

                continue;
            }
            $existing = $out[(string) $p] ?? [];
            $merged = array_merge($existing, (array) $val);
            if (!isset($val['type'])) {
                $merged['type'] = 'public';
            }
            $out[(string) $p] = $merged;
        }
    }

    /**
     * `$override`
     *
     * @param array $base Base array.
     * @param array $override Override array.
     * @return array
     */
    private function mergeRecursiveDistinct(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (is_array($value) && isset($base[$key]) && is_array($base[$key])) {
                $base[$key] = $this->mergeRecursiveDistinct($base[$key], $value);

                continue;
            }

            $base[$key] = $value;
        }

        return $base;
    }

    /**
     * Convert the value.
     *
     * @param array $obj Source array.
     * @return array Result value.
     */
    private static function toUpperCase(array $obj): array
    {
        foreach (['country', 'state', 'region'] as $key) {
            if (isset($obj[$key]) && is_string($obj[$key])) {
                $obj[$key] = strtoupper($obj[$key]);
            }
        }

        return $obj;
    }
}
