<?php

declare(strict_types=1);

namespace Suzunone\DateHolidays\Parsers;

use Symfony\Component\Yaml\Yaml;

/**
 * symfony/yaml
 *
 * YamlLoader tests.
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
class YamlLoader
{
    /**
     * Load data.
     *
     * @param string $path Key path.
     * @return array Result value.
     */
    public function parseFile(string $path): array
    {
        return Yaml::parseFile($path) ?? [];
    }

    /**
     * Return the expected value.
     *
     * @param string $pattern Glob pattern.
     * @return string[] Result value.
     */
    public function glob(string $pattern): array
    {
        return glob($pattern) ?: [];
    }
}
