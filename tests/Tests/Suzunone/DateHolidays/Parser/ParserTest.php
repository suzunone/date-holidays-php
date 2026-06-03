<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\Parser;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Parsers\Parser;
use Tests\Suzunone\DateHolidays\InvokeTrait;

/**
 * ParserTest tests.
 *
 * Verifies the expected behavior.
 * - JP.yaml: https://www8.cao.go.jp/chosei/shukujitsu/gaiyou.html
 * - US.yaml: https://www4.law.cornell.edu/uscode/html/uscode05/usc_sec_05_00006103----000-.html
 * - DE.yaml: https://de.m.wikipedia.org/wiki/Feiertage_in_Deutschland
 * - AT.yaml: https://de.m.wikipedia.org/wiki/Feiertage_in_%C3%96sterreich
 */
#[CoversClass(Parser::class)]
class ParserTest extends TestCase
{
    use InvokeTrait;

    /**
     * Return the expected value.
     *
     * @return array<string, array{array<mixed>, string}>
     */
    public static function provideParserFixture(): array
    {
        $path = dirname(__DIR__, 5) . '/tests/parser-fixtures/parser.json';
        $fixtures = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        $cases = [];
        foreach ($fixtures as $rule => $expected) {
            $cases[$rule] = [$expected, $rule];
        }

        return $cases;
    }

    #[DataProvider('provideParserFixture')]
    public function test_parse_matches_js_fixture(array $expected, string $rule): void
    {
        $parser = new Parser();
        $tokens = $parser->parse($rule);

        $this->assertSame(0, $parser->error, 'Parser error for rule: ' . $rule);
        $this->assertSame(
            self::normalizeAssociativeOrder($expected),
            self::normalizeAssociativeOrder($tokens),
        );
    }

    /**
     * @param array<mixed> $value
     * @return array<mixed>
     */
    private static function normalizeAssociativeOrder(array $value): array
    {
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = self::normalizeAssociativeOrder($item);
            }
        }

        if (!array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }

    // -------------------------------------------------------------------------
    // Date handling.
    // -------------------------------------------------------------------------

    /**
     * Date handling.
     *
     * @return array<string, array{array<mixed>, string}>
     */
    public static function provideDate(): array
    {
        return [
            // @source JP.yaml 01-01:
            '月日のみ' => [
                [['fn' => 'gregorian', 'year' => null, 'month' => 1, 'day' => 1]],
                '01-01',
            ],
            // @source JP.yaml 2019-04-30:
            '年月日' => [
                [['fn' => 'gregorian', 'year' => 2019, 'month' => 4, 'day' => 30]],
                '2019-04-30',
            ],
            // @source JP.yaml 12-25:
            '12月25日' => [
                [['fn' => 'gregorian', 'year' => null, 'month' => 12, 'day' => 25]],
                '12-25',
            ],
            // Verifies the expected behavior.
            '先頭ゼロなし月日' => [
                [['fn' => 'gregorian', 'year' => null, 'month' => 3, 'day' => 7]],
                '3-7',
            ],
        ];
    }

    #[DataProvider('provideDate')]
    public function test_parse_date(array $expected, string $rule): void
    {
        $tokens = (new Parser())->parse($rule);
        $this->assertSame($expected, $tokens);
    }

    // -------------------------------------------------------------------------
    // DataProvider:
    // -------------------------------------------------------------------------

    /**
     * Verifies the expected behavior.
     *
     * @return array<string, array{array<mixed>, string}>
     */
    public static function provideCalendar(): array
    {
        return [
            // @source DE.yaml easter -2:
            'イースター オフセットなし' => [
                [['fn' => 'easter', 'type' => 'easter', 'offset' => 0]],
                'easter',
            ],
            // @source AT.yaml easter 1:
            'イースター プラスオフセット' => [
                [['fn' => 'easter', 'type' => 'easter', 'offset' => 1]],
                'easter 1',
            ],
            // @source DE.yaml easter -48:
            'イースター マイナスオフセット' => [
                [['fn' => 'easter', 'type' => 'easter', 'offset' => -48]],
                'easter -48',
            ],
            // @source RU.yaml orthodox
            '正教イースター' => [
                [['fn' => 'easter', 'type' => 'orthodox', 'offset' => 0]],
                'orthodox',
            ],
            // @source JP.yaml march equinox in +09:00:
            '春分（タイムゾーン付き）' => [
                [['fn' => 'equinox', 'season' => 'march', 'timezone' => '+09:00']],
                'march equinox in +09:00',
            ],
            // @source JP.yaml september equinox in +09:00:
            '秋分（タイムゾーン付き）' => [
                [['fn' => 'equinox', 'season' => 'september', 'timezone' => '+09:00']],
                'september equinox in +09:00',
            ],
            // Timezone handling.
            '春分（タイムゾーンなし）' => [
                [['fn' => 'equinox', 'season' => 'june', 'timezone' => 'GMT']],
                'june solstice',
            ],
            // @source RS.yamlorthodox Christmas: 01-07
            'ユリウス暦' => [
                [['fn' => 'julian', 'year' => null, 'month' => 1, 'day' => 7]],
                'julian 01-07',
            ],
            // @source SA.yaml1 Muharram:
            'イスラム暦' => [
                [['fn' => 'islamic', 'day' => 1, 'month' => 1, 'year' => null]],
                '1 Muharram',
            ],
            // @source SA.yaml 10 Muharram:
            'イスラム暦（Muharram 10日）' => [
                [['fn' => 'islamic', 'day' => 10, 'month' => 1, 'year' => null]],
                '10 Muharram',
            ],
            // @source IL.yaml15 Nisan:
            'ヘブライ暦（Nisan）' => [
                [['fn' => 'hebrew', 'day' => 15, 'month' => 1, 'year' => null]],
                '15 Nisan',
            ],
            // Verify the expected behavior.
            'ヘブライ暦（AdarII）' => [
                [['fn' => 'hebrew', 'day' => 1, 'month' => 13, 'year' => null]],
                '1 AdarII',
            ],
            // Verify the expected behavior.
            'ヘブライ暦（Adar）' => [
                [['fn' => 'hebrew', 'day' => 1, 'month' => 12, 'year' => null]],
                '1 Adar',
            ],
            // @source IR.yaml1 Farvardin:
            'ジャラーリー暦' => [
                [['fn' => 'jalaali', 'day' => 1, 'month' => 1, 'year' => null]],
                '1 Farvardin',
            ],
            // @source CN.yamlchinese 1-0-1:
            '中国太陰暦' => [
                [['fn' => 'chinese', 'cycle' => null, 'year' => null, 'month' => 1, 'leapMonth' => false, 'day' => 1, 'timezone' => null]],
                'chinese 1-0-1',
            ],
            // Leap-month or leap-year handling.
            '中国太陰暦（閏月）' => [
                [['fn' => 'chinese', 'cycle' => null, 'year' => null, 'month' => 1, 'leapMonth' => true, 'day' => 1, 'timezone' => null]],
                'chinese 1-1-1',
            ],
            // @source CN.yaml chinese solarterm
            '中国太陽節気' => [
                [['fn' => 'chinese', 'cycle' => null, 'year' => null, 'solarterm' => 1, 'day' => 1, 'timezone' => null]],
                'chinese 1-1 solarterm',
            ],
            // @source BD.yamlbengali-revised 01-01
            'ベンガル暦' => [
                [['fn' => 'bengali-revised', 'year' => null, 'month' => 1, 'day' => 1]],
                'bengali-revised 01-01',
            ],
        ];
    }

    #[DataProvider('provideCalendar')]
    public function test_parse_calendar(array $expected, string $rule): void
    {
        $tokens = (new Parser())->parse($rule);
        $this->assertSame($expected, $tokens);
    }

    // -------------------------------------------------------------------------
    // DataProvider: rules.
    // -------------------------------------------------------------------------

    /**
     * Rule behavior.
     *
     * @return array<string, array{array<mixed>, string}>
     */
    public static function provideRule(): array
    {
        return [
            // @source US.yaml 3rd monday in January:
            'dateDir 序数曜日' => [
                [
                    ['fn' => 'gregorian', 'day' => 1, 'month' => 1, 'year' => null],
                    ['rule' => 'dateDir', 'count' => 3, 'weekday' => 'monday', 'direction' => 'after'],
                ],
                '3rd monday in January',
            ],
            // @source US.yaml monday before 06-01:
            'dateDir before' => [
                [
                    ['fn' => 'gregorian', 'year' => null, 'month' => 6, 'day' => 1],
                    ['rule' => 'dateDir', 'count' => 1, 'weekday' => 'monday', 'direction' => 'before'],
                ],
                'monday before 06-01',
            ],
            // @source JP.yaml 05-04 not on sunday, monday:
            'weekday not on' => [
                [
                    ['fn' => 'gregorian', 'year' => null, 'month' => 5, 'day' => 4],
                    ['rule' => 'weekday', 'not' => true, 'if' => ['sunday', 'monday']],
                ],
                '05-04 not on sunday, monday',
            ],
            // @source US.yaml in even years
            'year cardinality even' => [
                [['rule' => 'year', 'cardinality' => 'even', 'every' => null, 'since' => null]],
                'in even years',
            ],
            // @source in odd years
            'year cardinality odd' => [
                [['rule' => 'year', 'cardinality' => 'odd', 'every' => null, 'since' => null]],
                'in odd years',
            ],
            // leap year
            'year cardinality leap' => [
                [['rule' => 'year', 'cardinality' => 'leap', 'every' => null, 'since' => null]],
                'in leap years',
            ],
            // non-leap year
            'year cardinality non-leap' => [
                [['rule' => 'year', 'cardinality' => 'non-leap', 'every' => null, 'since' => null]],
                'in non-leap years',
            ],
            // @source every N years since YYYY
            'year every since' => [
                [['rule' => 'year', 'cardinality' => null, 'every' => 4, 'since' => 1848]],
                'every 4 years since 1848',
            ],
            // @source DE.yaml is public holiday:
            'bridge（タイプあり）' => [
                [['rule' => 'bridge', 'type' => 'public']],
                'is public holiday',
            ],
            // @source bridge
            'bridge（タイプなし）' => [
                [['rule' => 'bridge', 'type' => null]],
                'is holiday',
            ],
            // @source if is public holiday then next monday
            'ruleIfHoliday' => [
                [['rule' => 'ruleIfHoliday', 'type' => 'public', 'count' => 1, 'direction' => 'next', 'weekday' => 'monday', 'omit' => []]],
                'if is public holiday then next monday',
            ],
            // @source AT.yaml "12-24 14:00":
            'time' => [
                [
                    ['fn' => 'gregorian', 'year' => null, 'month' => 12, 'day' => 24],
                    ['rule' => 'time', 'hour' => 14, 'minute' => 0],
                ],
                '12-24 14:00',
            ],
            // ISO 8601 duration P1D = 24h
            'duration P1D' => [
                [['rule' => 'duration', 'duration' => 24]],
                'P1D',
            ],
            // @source JP.yaml since 1948-07-20:
            'activeFrom 年月日' => [
                [['rule' => 'activeFrom', 'year' => 1948, 'month' => 7, 'day' => 20]],
                'since 1948-07-20',
            ],
            // Verifies the expected behavior.
            'activeFrom 年のみ' => [
                [['rule' => 'activeFrom', 'year' => 2000, 'month' => 1, 'day' => 1]],
                'since 2000',
            ],
            // @source JP.yaml prior to 1999-12-31:
            'activeTo 年月日' => [
                [['rule' => 'activeTo', 'year' => 1999, 'month' => 12, 'day' => 31]],
                'prior to 1999-12-31',
            ],
            // Verifies the expected behavior.
            'activeTo 年のみ' => [
                [['rule' => 'activeTo', 'year' => 2000, 'month' => 1, 'day' => 1]],
                'prior to 2000',
            ],
        ];
    }

    #[DataProvider('provideRule')]
    public function test_parse_rule(array $expected, string $rule): void
    {
        $tokens = (new Parser())->parse($rule);
        $this->assertSame($expected, $tokens);
    }

    // -------------------------------------------------------------------------
    // DataProvider: modifiers.
    // -------------------------------------------------------------------------

    /**
     * Verifies the expected behavior.
     *
     * @return array<string, array{string, string}>
     */
    public static function provideModifier(): array
    {
        return [
            // @source JP.yaml substitutes 01-01 ...:
            'substitutes' => ['substitutes', 'substitutes'],
            'and' => ['and', 'and'],
            'if' => ['if', 'if'],
            'then' => ['then', 'then'],
            'if equal' => ['if equal', 'if equal'],
        ];
    }

    #[DataProvider('provideModifier')]
    public function test_parse_modifier(string $expected, string $rule): void
    {
        $tokens = (new Parser())->parse($rule);
        $this->assertCount(1, $tokens);
        $this->assertSame($expected, $tokens[0]['modifier']);
    }

    // -------------------------------------------------------------------------
    // Individual tests.
    // -------------------------------------------------------------------------

    /**
     * Return the expected value.
     *
     * @source JP.yaml "04-29 and if sunday then next monday #1" #1
     */
    public function test_parse_same_day_hash_is_skipped(): void
    {
        $tokens = (new Parser())->parse('#1');
        $this->assertSame([], $tokens);
    }

    /**
     * January fn=gregorian, month=1, day=1
     *
     * @source names.yaml
     */
    public function test_parse_date_month(): void
    {
        $tokens = (new Parser())->parse('January');
        $this->assertSame([
            ['fn' => 'gregorian', 'day' => 1, 'month' => 1, 'year' => null],
        ], $tokens);
    }

    /**
     * Date handling.
     *
     * @source Parser.js _reorder()
     */
    public function test_parse_reorder_dateDir(): void
    {
        // "3rd monday in January"
        // [gregorian(Jan), dateDir(3rd monday after)]
        $tokens = (new Parser())->parse('3rd monday in January');
        $this->assertCount(2, $tokens);
        $this->assertSame('gregorian', $tokens[0]['fn']);
        $this->assertSame('dateDir', $tokens[1]['rule']);
    }

    /**
     * Rule behavior.
     *
     * @source Parser.js _tokenize() error handling
     */
    public function test_parse_unknown_rule_increments_error(): void
    {
        $parser = new Parser();
        $parser->parse('zzz_invalid_token!!!');
        $this->assertGreaterThan(0, $parser->error);
    }

    /**
     * Verify the expected behavior.
     *
     * @source JP.yaml "substitutes 01-01 if sunday then next monday"
     */
    public function test_parse_complex_substitutes(): void
    {
        $tokens = (new Parser())->parse('substitutes 01-01 if sunday then next monday');

        // modifier(substitutes), gregorian(01-01), dateIfThen(if sunday then next monday)
        $this->assertGreaterThanOrEqual(3, count($tokens));

        $modifiers = array_filter($tokens, fn ($t) => isset($t['modifier']));
        $this->assertNotEmpty($modifiers);

        $dates = array_filter($tokens, fn ($t) => isset($t['fn']) && $t['fn'] === 'gregorian');
        $this->assertNotEmpty($dates);

        $ifThens = array_filter($tokens, fn ($t) => isset($t['rule']) && $t['rule'] === 'dateIfThen');
        $this->assertNotEmpty($ifThens);
        $ifThen = array_values($ifThens)[0];
        $this->assertSame(['sunday'], $ifThen['if']);
        $this->assertSame('next', $ifThen['direction']);
        $this->assertSame('monday', $ifThen['then']);
    }

    /**
     * Rule behavior.
     *
     * @source AT.yaml "12-24 14:00 if sunday then 00:00"
     */
    public function test_parse_dateIfThen_with_time_sub_rule(): void
    {
        $tokens = (new Parser())->parse('if sunday then next monday 14:00');

        $ifThens = array_filter($tokens, fn ($t) => isset($t['rule']) && $t['rule'] === 'dateIfThen');
        $this->assertNotEmpty($ifThens);
        $ifThen = array_values($ifThens)[0];
        $this->assertArrayHasKey('rules', $ifThen);
        $this->assertSame('time', $ifThen['rules'][0]['rule']);
    }

    /**
     * fns
     *
     * @source Parser.js new Parser(['_ruleTime', '_ruleDuration'])
     */
    public function test_parse_custom_fns(): void
    {
        $parser = new Parser(['_ruleTime', '_ruleDuration']);
        $tokens = $parser->parse('14:00 P1D');

        $this->assertCount(2, $tokens);
        $this->assertSame('time', $tokens[0]['rule']);
        $this->assertSame('duration', $tokens[1]['rule']);
    }

    /**
     * duration PT2H30M = 2.5h
     */
    public function test_parse_duration_hours_minutes(): void
    {
        $tokens = (new Parser())->parse('PT2H30M');
        $this->assertSame(2.5, $tokens[0]['duration']);
    }

    /**
     * TT14
     */
    public function test_parse_time_T_format(): void
    {
        $tokens = (new Parser(['_ruleTime']))->parse('T14');
        $this->assertCount(1, $tokens);
        $this->assertSame(14, $tokens[0]['hour']);
        $this->assertSame(0, $tokens[0]['minute']);
    }

    /**
     * Rule behavior.
     *
     * @source US.yaml "on sunday"
     */
    public function test_parse_weekday_without_not(): void
    {
        $tokens = (new Parser())->parse('on sunday');
        $this->assertCount(1, $tokens);
        $this->assertFalse($tokens[0]['not']);
        $this->assertSame(['sunday'], $tokens[0]['if']);
    }

    /**
     * Date handling.
     *
     * @source Parser.js _reorder() modifier handling
     */
    public function test_reorder_moves_modifier_after_date(): void
    {
        // Date handling.
        $tokens = (new Parser())->parse('substitutes 01-01');
        // Date handling.
        $this->assertSame('gregorian', $tokens[0]['fn']);
    }

    /**
     * ruleIfHoliday omit
     */
    public function test_parse_ruleIfHoliday_with_omit(): void
    {
        $tokens = (new Parser())->parse('if is public holiday then next monday omit sunday');
        $this->assertCount(1, $tokens);
        $this->assertSame(['sunday'], $tokens[0]['omit']);
    }

    /**
     * Filter behavior.
     *
     * @source Parser.js lowerCaseWeekdayWithoutDay: 'day' -> undefined (null in PHP)
     */
    public function test_parse_ruleIfHoliday_omit_day_is_filtered(): void
    {
        $tokens = (new Parser())->parse('if is public holiday then next monday omit day');
        $this->assertSame([], $tokens[0]['omit']);
    }

    /**
     * Fallback behavior.
     *
     * @source Parser.js PAT_DAYS includes 'day' as special weekday token
     */
    public function test_parse_dateDir_with_day(): void
    {
        // "day before 06-01" dateDir weekday='day'
        $tokens = (new Parser())->parse('day before 06-01');
        $dateDirTokens = array_filter($tokens, fn ($t) => isset($t['rule']) && $t['rule'] === 'dateDir');
        $this->assertNotEmpty($dateDirTokens);
        $dateDir = array_values($dateDirTokens)[0];
        $this->assertSame('day', $dateDir['weekday']);
    }
}
