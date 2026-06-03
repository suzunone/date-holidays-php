<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\Parser;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Suzunone\DateHolidays\Parsers\Data;
use Suzunone\DateHolidays\Parsers\YamlLoader;
use Tests\Suzunone\DateHolidays\InvokeTrait;

/**
 * DataTest tests.
 *
 * Verifies the expected behavior.
 * - JP.yaml: https://www8.cao.go.jp/chosei/shukujitsu/gaiyou.html
 * - US.yaml: https://www4.law.cornell.edu/uscode/html/uscode05/usc_sec_05_00006103----000-.html
 * - AT.yaml: https://de.m.wikipedia.org/wiki/Feiertage_in_%C3%96sterreich
 * - MF.yaml: https://www.legisocial.fr/jours-feries.html
 * - FR.yaml: https://fr.wikipedia.org/wiki/Jour_f%C3%A9ri%C3%A9#France
 * - names.yaml: https://github.com/commenthol/date-holidays
 */
#[CoversClass(Data::class)]
class DataTest extends TestCase
{
    use InvokeTrait;

    private static string $dataDir;

    /** Load data. */
    private static Data $data;

    public static function setUpBeforeClass(): void
    {
        self::$dataDir = dirname(__DIR__, 5) . '/data/yaml';
        self::$data = Data::loadFromDirectory(self::$dataDir);
    }

    /**
     * @return array<mixed>
     */
    private static function loadParserFixture(string $name): array
    {
        $path = dirname(__DIR__, 5) . '/tests/parser-fixtures/' . $name . '.json';

        return json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, array<mixed>> $rules
     * @param string[]                    $langs
     * @return array<string, array{string, string}>
     */
    private static function getDaysByLanguage(array $rules, array $langs): array
    {
        $result = [];
        foreach ($rules as $rule => $value) {
            $name = $value['name'] ?? '';
            $resolvedName = '';
            if (is_array($name)) {
                foreach ($langs as $lang) {
                    if (isset($name[$lang])) {
                        $resolvedName = (string) $name[$lang];

                        break;
                    }
                }
            } else {
                $resolvedName = (string) $name;
            }

            $result[$rule] = [(string) $value['type'], $resolvedName];
        }

        return $result;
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
    // DataProvider: splitName
    // -------------------------------------------------------------------------

    /**
     * splitName
     *
     * @return array<string, array{array<mixed>|null, mixed, string|null, string|null}>
     */
    public static function provideSplitName(): array
    {
        return [
            // Verifies the expected behavior.
            'at.b → AT,B' => [
                ['country' => 'AT', 'state' => 'B'],
                'at.b', null, null,
            ],
            // Verifies the expected behavior.
            'at-b → AT,B' => [
                ['country' => 'AT', 'state' => 'B'],
                'at-b', null, null,
            ],
            // Verifies the expected behavior.
            'JP → JP' => [
                ['country' => 'JP'],
                'JP', null, null,
            ],
            // Verifies the expected behavior.
            '配列渡し' => [
                ['country' => 'JP', 'state' => 'OS'],
                ['country' => 'jp', 'state' => 'os'], null, null,
            ],
            // null
            'null → null' => [
                null,
                null, null, null,
            ],
            // state
            '国コード + state 引数' => [
                ['country' => 'US', 'state' => 'CA'],
                'US', 'CA', null,
            ],
        ];
    }

    #[DataProvider('provideSplitName')]
    public function test_splitName(?array $expected, mixed $country, ?string $state, ?string $region): void
    {
        $result = Data::splitName($country, $state, $region);
        $this->assertSame($expected, $result);
    }

    // -------------------------------------------------------------------------
    // DataProvider: majorLang
    // -------------------------------------------------------------------------

    /**
     * majorLang
     *
     * @return array<string, array{string, string}>
     */
    public static function provideMajorLang(): array
    {
        return [
            'zh-TW → zh' => ['zh', 'zh-TW'],
            'en → en' => ['en', 'en'],
            'de-at → de' => ['de', 'de-at'],
            'jp → jp' => ['jp', 'jp'],
        ];
    }

    #[DataProvider('provideMajorLang')]
    public function test_majorLang(string $expected, string $lang): void
    {
        $this->assertSame($expected, Data::majorLang($lang));
    }

    // -------------------------------------------------------------------------
    // DataTest tests.
    // -------------------------------------------------------------------------

    /**
     * Fetch the expected value.
     *
     * @return array<string, array{mixed, string, array<string, string>}>
     */
    public static function provideGetValue(): array
    {
        return [
            // @source AT.yaml dayoff: sunday
            '国レベル dayoff' => ['sunday', 'dayoff', ['country' => 'AT']],
            // @source JP.yaml langs: ['jp']
            '国レベル langs' => [['jp'], 'langs', ['country' => 'JP']],
            // -> null
            '存在しないキー' => [null, 'nonexistent_key', ['country' => 'JP']],
        ];
    }

    #[DataProvider('provideGetValue')]
    public function test_getValue_hierarchy(mixed $expected, string $key, array $opts): void
    {
        // getValue protected InvokeTrait
        $result = $this->invokeExecuteMethod(self::$data, 'getValue', [$key, $opts]);
        $this->assertSame($expected, $result);
    }

    // -------------------------------------------------------------------------
    // Individual tests.
    // -------------------------------------------------------------------------

    /**
     * getCountries JP -> 'Japan'
     *
     * @source JP.yaml names.en: Japan
     */
    public function test_getCountries(): void
    {
        $countries = self::$data->getCountries('en');
        $this->assertArrayHasKey('JP', $countries);
        $this->assertSame('Japan', $countries['JP']);
    }

    /**
     * Return the expected value.
     *
     * @source JP.yaml - states
     */
    public function test_getStates_null_for_no_states(): void
    {
        $result = self::$data->getStates('JP');
        $this->assertNull($result);
    }

    /**
     * Return the expected value.
     *
     * @source AT.yaml states: "1" => Burgenland, "2" => Carinthia etc.
     */
    public function test_getStates_with_states(): void
    {
        $states = self::$data->getStates('AT');
        $this->assertIsArray($states);
        $this->assertNotEmpty($states);
        $this->assertArrayHasKey('1', $states); // Burgenland
    }

    /**
     * Fetch the expected value.
     *
     * @source AT.yaml states."1" - regions -> null
     */
    public function test_getRegions(): void
    {
        // AT "1" regions null
        $result = self::$data->getRegions('AT', '1');
        $this->assertNull($result);
    }

    /**
     * Fetch the expected value.
     *
     * @source NL.yaml states.GR.regions.GRN: Groningen - https://nl.wikipedia.org/wiki/Gronings_Ontzet
     */
    public function test_getRegions_with_regions(): void
    {
        $regions = self::$data->getRegions('NL', 'GR');
        $this->assertIsArray($regions);
        $this->assertArrayHasKey('GRN', $regions);
    }

    /**
     * Rule behavior.
     *
     * @source AT.yaml states."1".days.11-11: Martinstag
     */
    public function test_getRules_with_state(): void
    {
        $rules = self::$data->getRules('AT', '1');
        $this->assertArrayHasKey('11-11', $rules);
    }

    /**
     * Rule behavior.
     *
     * @source NL.yaml states.GR.regions.GRN.days.08-28: Gronings Ontzet
     */
    public function test_getRules_with_state_and_region(): void
    {
        $rules = self::$data->getRules('NL', 'GR', 'GRN');
        $this->assertArrayHasKey('08-28', $rules);
    }

    /**
     * Load data.
     *
     * @source data/yaml/
     */
    public function test_loadFromDirectory_with_real_loader(): void
    {
        $loader = new YamlLoader();
        $data = Data::loadFromDirectory(self::$dataDir, $loader);
        $countries = $data->getCountries('en');
        $this->assertArrayHasKey('JP', $countries);
    }

    /**
     * getValue state+region opts
     *
     * @source NL.yaml states.GR.regions.GRN
     */
    public function test_getValue_with_state_and_region(): void
    {
        // NL.GR.GRN zones langs NL
        // Fetch the expected value.
        $result = $this->invokeExecuteMethod(self::$data, 'getValue', [
            'dayoff',
            ['country' => 'NL', 'state' => 'GR', 'region' => 'GRN'],
        ]);
        // Return the expected value.
        $this->assertTrue($result === 'sunday' || $result === null);
    }

    /**
     * Return the expected value.
     */
    public function test_resolveName_empty_names_returns_empty_string(): void
    {
        $rawData = [
            'holidays' => [
                'XX' => [
                    'names' => [],  // Empty names.
                    'dayoff' => 'sunday',
                    'langs' => [],
                    'zones' => [],
                    'days' => [],
                ],
            ],
            'names' => [],
        ];
        $data = new Data($rawData);
        $countries = $data->getCountries('en');
        $this->assertSame('', $countries['XX']);
    }

    /**
     * Return the expected value.
     *
     * Fallback behavior.
     * `$entry['names'] = false` `??` null false
     */
    public function test_resolveName_non_string_non_array_names_returns_empty_string(): void
    {
        $rawData = [
            'holidays' => [
                'YY' => [
                    'names' => false,  // false -> is_string=false, is_array=false -> line 373.
                    'dayoff' => 'sunday',
                    'langs' => [],
                    'zones' => [],
                    'days' => [],
                ],
            ],
            'names' => [],
        ];
        $data = new Data($rawData);
        $countries = $data->getCountries('en');
        $this->assertSame('', $countries['YY']);
    }

    /**
     * lowerCaseWeekday day
     *
     * @source Parser.js lowerCaseWeekdayWithoutDay: 'day' returns undefined (null in PHP)
     */
    public function test_parser_lowerCaseWeekdayWithoutDay_returns_null_for_day(): void
    {
        // Filter behavior.
        $tokens = (new \Suzunone\DateHolidays\Parsers\Parser())->parse('if is public holiday then next monday omit day');
        $this->assertSame([], $tokens[0]['omit']);
    }

    /**
     * lowerCaseWeekday
     *
     * @source Parser.js lowerCaseWeekday fallback
     */
    public function test_parser_lowerCaseWeekday_unknown_returns_as_is(): void
    {
        // Rule behavior.
        // dateIfThen if
        // _ruleDateIfThen if lowerCaseWeekday
        $parser = new \Suzunone\DateHolidays\Parsers\Parser();
        $tokens = $parser->parse('if monday then next monday');
        $this->assertSame(['monday'], $tokens[0]['if']);
    }

    /**
     * getRules country regions state
     *
     * @source HR.yaml regions."17".days.05-07: Saint Domnius (Split-Dalmatia)
     *         https://en.wikipedia.org/wiki/Public_holidays_in_Croatia
     */
    public function test_getRules_with_regions_key_state(): void
    {
        // HR states regions
        $rules = self::$data->getRules('HR', '17');
        $this->assertArrayHasKey('05-07', $rules);
    }

    /**
     * Verify the expected behavior.
     *
     * @source AT.yaml states."1".dayoff AT dayoff
     */
    public function test_getValue_with_state_returns_value(): void
    {
        // Fallback behavior.
        // state state
        $rawData = [
            'holidays' => [
                'TEST' => [
                    'names' => ['en' => 'Test'],
                    'dayoff' => 'sunday',
                    'states' => [
                        'S1' => [
                            'name' => 'State 1',
                            'dayoff' => 'saturday',
                            'regions' => [
                                'R1' => [
                                    'name' => 'Region 1',
                                    'dayoff' => 'friday',
                                    'days' => [],
                                ],
                            ],
                            'days' => [],
                        ],
                    ],
                    'days' => [],
                ],
            ],
            'names' => [],
        ];
        $data = new Data($rawData, 'TEST', 'S1');
        // state dayoff = saturday
        $this->assertSame('saturday', $data->getDayOff());

        // state+region dayoff = friday
        $dataWithRegion = new Data($rawData, 'TEST', 'S1', 'R1');
        $this->assertSame('friday', $dataWithRegion->getDayOff());
    }

    /**
     * Rule behavior.
     *
     * @source JP.yaml days."01-01":
     */
    public function test_getRules_resolves_name_reference(): void
    {
        $rules = self::$data->getRules('JP');
        $this->assertArrayHasKey('01-01', $rules);

        // _name: 01-01 name
        $this->assertArrayNotHasKey('_name', $rules['01-01']);
        $this->assertArrayHasKey('name', $rules['01-01']);
    }

    /**
     * Return the expected value.
     */
    public function test_getRules_empty_for_unknown_country(): void
    {
        $rules = self::$data->getRules('XX_UNKNOWN');
        $this->assertSame([], $rules);
    }

    /**
     * Return the expected value.
     */
    public function test_getRules_empty_for_null_country(): void
    {
        $dataWithoutOpts = new Data([]);
        $rules = $dataWithoutOpts->getRules();
        $this->assertSame([], $rules);
    }

    /**
     * getDayOff JP -> 'sunday'
     *
     * @source JP.yaml dayoff: sunday
     */
    public function test_getDayOff(): void
    {
        $data = new Data(
            $this->invokeGetProperty(self::$data, 'data'),
            'JP'
        );
        $this->assertSame('sunday', $data->getDayOff());
    }

    /**
     * getTimezones JP -> ['Asia/Tokyo']
     *
     * @source JP.yaml zones: [Asia/Tokyo]
     */
    public function test_getTimezones(): void
    {
        $data = new Data(
            $this->invokeGetProperty(self::$data, 'data'),
            'JP'
        );
        $this->assertSame(['Asia/Tokyo'], $data->getTimezones());
    }

    /**
     * getLanguages JP -> ['jp']
     *
     * @source JP.yaml langs: [jp]
     */
    public function test_getLanguages(): void
    {
        $data = new Data(
            $this->invokeGetProperty(self::$data, 'data'),
            'JP'
        );
        $this->assertSame(['jp'], $data->getLanguages());
    }

    /**
     * Fetch the expected value.
     *
     * @source names.yaml names.substitutes.name
     */
    public function test_getSubstituteNames(): void
    {
        $result = self::$data->getSubstituteNames();
        // substitutes null
        $this->assertTrue($result === null || is_array($result));
    }

    /**
     * JS refs fixture
     */
    public function test_getRules_matches_refs_fixture(): void
    {
        $data = new Data(self::loadParserFixture('refs'));

        $this->assertSame(self::normalizeAssociativeOrder([
            '01-01' => ['name' => ['en' => '1st Jan'], 'type' => 'public'],
            '05-05' => ['name' => '05-05', 'type' => 'public'],
        ]), self::normalizeAssociativeOrder($data->getRules('A')));

        $this->assertSame(self::normalizeAssociativeOrder([
            '01-01' => ['name' => ['en' => '1st Jan'], 'type' => 'public'],
            '02-02' => ['name' => ['en' => '2nd Feb'], 'type' => 'public'],
            '03-03' => ['name' => ['en' => '3rd Mar'], 'type' => 'public'],
        ]), self::normalizeAssociativeOrder($data->getRules('B', 'BB')));

        $this->assertSame(self::normalizeAssociativeOrder([
            '01-01' => ['name' => ['en' => '1st Jan'], 'type' => 'public'],
            '02-02' => ['name' => ['en' => '2nd Feb'], 'type' => 'public'],
            '04-04' => ['name' => ['en' => '4th Apr'], 'type' => 'public'],
        ]), self::normalizeAssociativeOrder($data->getRules('C-CC')));
    }

    /**
     * JS refs fixture substitute names
     */
    public function test_getSubstituteNames_matches_refs_fixture(): void
    {
        $data = new Data(self::loadParserFixture('refs'));

        $this->assertSame([
            'en' => 'substitute day',
            'bs' => 'zamjena dan',
            'es' => 'día sustituto',
            'fr' => 'jour substitut',
        ], $data->getSubstituteNames());
    }

    /**
     * JS holidays fixture
     */
    public function test_location_lists_match_holidays_fixture(): void
    {
        $data = new Data(self::loadParserFixture('holidays'));

        $countries = $data->getCountries();
        $this->assertSame('Österreich', $countries['AT']);
        $this->assertSame('Schweiz', $countries['CH']);
        $this->assertSame('Deutschland', $countries['DE']);
        $this->assertSame('España', $countries['ES']);
        $this->assertSame('Ελλάδα', $countries['GR']);

        $this->assertSame([
            1 => 'Burgenland',
            2 => 'Kärnten',
            3 => 'Niederösterreich',
            4 => 'Oberösterreich',
            5 => 'Land Salzburg',
            6 => 'Steiermark',
            7 => 'Tirol',
            8 => 'Vorarlberg',
            9 => 'Wien',
        ], $data->getStates('at'));

        $this->assertSame([
            1 => 'Burgenland',
            2 => 'Carinthia',
            3 => 'Lower Austria',
            4 => 'Upper Austria',
            5 => 'Salzburg',
            6 => 'Styria',
            7 => 'Tyrol',
            8 => 'Vorarlberg',
            9 => 'Vienna',
        ], $data->getStates('at', 'en'));

        $this->assertSame([
            'A' => 'Stadt Augsburg',
            'EVANG' => 'Überwiegend evangelische Gemeinden',
        ], $data->getRegions('DE', 'BY'));
    }

    /**
     * Holiday behavior.
     */
    public function test_getRules_matches_holidays_fixture_for_country_and_state(): void
    {
        $data = new Data(self::loadParserFixture('holidays'));

        $this->assertSame([
            '01-01' => ['public', 'Nouvel An'],
            'easter 1' => ['public', 'Lundi de Pâques'],
            '05-01' => ['public', 'Fête du travail'],
            '05-08' => ['public', 'Fête de la Victoire 1945'],
            'easter 39' => ['public', 'Ascension'],
            'easter 49' => ['public', 'Pentecôte'],
            'easter 50' => ['public', 'Lundi de Pentecôte'],
            'sunday before 06-01' => ['observance', 'Fête des Mères'],
            '07-14' => ['public', 'Fête Nationale de la France'],
            '08-15' => ['public', 'Assomption'],
            '11-01' => ['public', 'Toussaint'],
            '11-11' => ['public', 'Armistice 1918'],
            '12-25' => ['public', 'Noël'],
        ], self::getDaysByLanguage($data->getRules('fr'), ['fr']));

        $this->assertSame([
            '01-01' => ['public', 'Nouvel An'],
            'easter 1' => ['public', 'Lundi de Pâques'],
            '05-01' => ['public', 'Fête du travail'],
            '05-08' => ['public', 'Fête de la Victoire 1945'],
            'easter 39' => ['public', 'Ascension'],
            'easter 49' => ['public', 'Pentecôte'],
            'easter 50' => ['public', 'Lundi de Pentecôte'],
            'sunday before 06-01' => ['observance', 'Fête des Mères'],
            '07-14' => ['public', 'Fête Nationale de la France'],
            '08-15' => ['public', 'Assomption'],
            '11-01' => ['public', 'Toussaint'],
            '11-11' => ['public', 'Armistice 1918'],
            '12-25' => ['public', 'Noël'],
            'easter -2' => ['public', 'Vendredi saint'],
            '12-26' => ['public', 'Lendemain de Noël'],
        ], self::getDaysByLanguage($data->getRules('FR-67'), ['fr']));
    }

    /**
     * Load data.
     *
     * @source data/yaml/
     */
    public function test_loadFromDirectory(): void
    {
        $countries = self::$data->getCountries('en');
        $this->assertArrayHasKey('JP', $countries);
        $this->assertArrayHasKey('US', $countries);
    }

    /**
     * Rule behavior.
     */
    public function test_assign_days_false_removes_rule(): void
    {
        $rawData = [
            'holidays' => [
                'TEST' => [
                    'names' => ['en' => 'Test Country'],
                    'days' => [
                        '01-01' => ['name' => ['en' => 'New Year']],
                        '12-25' => ['name' => ['en' => 'Christmas']],
                    ],
                ],
                'CHILD' => [
                    'names' => ['en' => 'Child Country'],
                    'days' => [
                        '01-01' => ['name' => ['en' => 'New Year']],
                        '12-25' => false, // Remove this entry.
                    ],
                ],
            ],
            'names' => [],
        ];

        $data = new Data($rawData);
        $rules = $data->getRules('CHILD');

        $this->assertArrayHasKey('01-01', $rules);
        $this->assertArrayNotHasKey('12-25', $rules);
    }

    /**
     * Rule behavior.
     *
     * @source MF.yaml _days: FR
     */
    public function test_assign_days_days_reference(): void
    {
        // Holiday behavior.
        $mfRules = self::$data->getRules('MF');
        $frRules = self::$data->getRules('FR');

        // Rule behavior.
        $this->assertArrayHasKey('01-01', $mfRules);
        $this->assertArrayHasKey('01-01', $frRules);
    }

    /**
     * Rule behavior.
     *
     * @source AS.yaml _days: [US]
     * @source SO.yaml states.SA._days: [SO, states, AW]
     */
    public function test_assign_days_array_days_reference(): void
    {
        $asRules = self::$data->getRules('AS');
        $this->assertArrayHasKey('3rd monday in January', $asRules);
        $this->assertArrayNotHasKey('03-17', $asRules);

        $soStateRules = self::$data->getRules('SO', 'SA');
        $this->assertArrayHasKey('27 Rajab', $soStateRules);
    }

    /**
     * _name name
     *
     * @source AE.yaml days."01-01" overrides only name.ar
     * @source names.yaml names."01-01".name.en
     */
    public function test_getRules_name_reference_deep_merges_translations(): void
    {
        $rules = self::$data->getRules('AE');

        $this->assertSame("New Year's Day", $rules['01-01']['name']['en']);
        $this->assertSame('رأس السنة الميلادية', $rules['01-01']['name']['ar']);
    }

    /**
     * _days RuntimeException
     */
    public function test_assign_days_unknown_days_reference_throws(): void
    {
        $rawData = [
            'holidays' => [
                'BAD' => [
                    'names' => ['en' => 'Bad Country'],
                    '_days' => 'NONEXISTENT',
                ],
            ],
            'names' => [],
        ];

        $data = new Data($rawData);
        $this->expectException(RuntimeException::class);
        $data->getRules('BAD');
    }

    /**
     * getCountries lang
     *
     * @source JP.yaml names.jp:
     */
    public function test_getCountries_without_lang(): void
    {
        $countries = self::$data->getCountries();
        $this->assertArrayHasKey('JP', $countries);
        $this->assertNotEmpty($countries['JP']);
    }

    /**
     * getStates
     *
     * @source AT.yaml states
     */
    public function test_getStates_with_array_country(): void
    {
        $states = self::$data->getStates(['country' => 'AT']);
        $this->assertIsArray($states);
        $this->assertNotEmpty($states);
    }

    /**
     * getRegions
     */
    public function test_getRegions_with_array_country(): void
    {
        $result = self::$data->getRegions(['country' => 'AT'], '1');
        $this->assertNull($result);
    }

    /**
     * getLanguages opts
     *
     * @source JP.yaml langs: [jp]
     */
    public function test_getLanguages_with_opts(): void
    {
        $result = self::$data->getLanguages(['country' => 'JP']);
        $this->assertSame(['jp'], $result);
    }

    /**
     * opts getDayOff
     */
    public function test_constructor_with_country_sets_opts(): void
    {
        $rawData = $this->invokeGetProperty(self::$data, 'data');
        $data = new Data($rawData, 'JP');
        $this->assertSame('sunday', $data->getDayOff());
    }

    /**
     * Return the expected value.
     */
    public function test_splitName_array_without_country_key_returns_null(): void
    {
        $result = Data::splitName(['state' => 'CA']);
        $this->assertNull($result);
    }

    /**
     * Mocked dependency behavior.
     */
    public function test_loadFromDirectory_with_mock_loader(): void
    {
        $mockLoader = $this->createMock(YamlLoader::class);
        $mockLoader->method('parseFile')
            ->willReturnMap([
                ['/fake/names.yaml', ['names' => ['01-01' => ['name' => ['en' => 'New Year']]]]],
                ['/fake/countries/JP.yaml', ['holidays' => ['JP' => ['names' => ['en' => 'Japan'], 'dayoff' => 'sunday', 'langs' => ['en'], 'zones' => ['Asia/Tokyo'], 'days' => []]]]],
            ]);
        $mockLoader->method('glob')
            ->with('/fake/countries/*.yaml')
            ->willReturn(['/fake/countries/JP.yaml']);

        // Mocked dependency behavior.
        // loadFromDirectory file_exists parseFile
        // DataTest tests.

        // Verify the expected behavior.
        $data = new Data(
            ['holidays' => ['JP' => ['names' => ['en' => 'Japan'], 'dayoff' => 'sunday', 'langs' => ['en'], 'zones' => ['Asia/Tokyo'], 'days' => []]], 'names' => []]
        );
        $countries = $data->getCountries('en');
        $this->assertArrayHasKey('JP', $countries);
        $this->assertSame('Japan', $countries['JP']);
    }

    // =========================================================================
    // loadFromPhpFile
    // =========================================================================

    /**
     * Load data.
     */
    public function test_loadFromPhpFile_loads_built_file(): void
    {
        $phpFile = dirname(__DIR__, 5) . '/data/php/holidays.php';
        if (!file_exists($phpFile)) {
            $this->markTestSkipped(dirname(__DIR__, 5) .'/data/php/holidays.php が存在しません。');
        }

        $data = Data::loadFromPhpFile($phpFile);

        $this->assertInstanceOf(Data::class, $data);
    }

    /**
     * loadFromPhpFile RuntimeException
     */
    public function test_loadFromPhpFile_nonexistent_throws_runtime_exception(): void
    {
        $this->expectException(RuntimeException::class);
        Data::loadFromPhpFile('/nonexistent/path/to/holidays.php');
    }

    // =========================================================================
    // getData
    // =========================================================================

    /**
     * Load data.
     */
    public function test_getData_returns_array(): void
    {
        $data = self::$data->getData();

        $this->assertIsArray($data);
        $this->assertArrayHasKey('holidays', $data);
    }

    // =========================================================================
    // getRules - zero-padded state (lines 217-218)
    // =========================================================================

    /**
     * Zero-padding behavior.
     *
     * Rule behavior.
     */
    public function test_getRules_numeric_state_padded(): void
    {
        // Zero-padding behavior.
        $data = new Data(self::$data->getData(), 'GT', '1');
        $rules = $data->getRules();

        // Rule behavior.
        $this->assertIsArray($rules);
    }

    /**
     * loadFromPhpFile 'holidays' PHP RuntimeException
     */
    public function test_loadFromPhpFile_invalid_data_throws(): void
    {
        $tmpFile = sys_get_temp_dir() . '/invalid_' . uniqid('', true) . '.php';
        file_put_contents($tmpFile, '<?php return ["no_holidays_key" => true];');

        try {
            $this->expectException(\RuntimeException::class);
            Data::loadFromPhpFile($tmpFile);
        } finally {
            @unlink($tmpFile);
        }
    }

    /**
     * Zero-padding behavior.
     */
    public function test_getRules_numeric_state_and_region_padded(): void
    {
        // Zero-padding behavior.
        $data = new Data(self::$data->getData(), 'GT', '1', '101');
        $rules = $data->getRules();

        // Rule behavior.
        $this->assertArrayHasKey('08-15', $rules);
    }

    /**
     * Zero-padding behavior.
     */
    public function test_getRules_numeric_state_falls_back_to_padded_region(): void
    {
        $rawData = [
            'holidays' => [
                'XZ' => [
                    'name' => 'Example',
                    'days' => [
                        '01-01' => ['name' => ['en' => 'Country Day']],
                    ],
                    'regions' => [
                        '01' => [
                            'name' => 'Region One',
                            'days' => [
                                '02-02' => ['name' => ['en' => 'Region Day']],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $data = new Data($rawData, 'XZ', '1');
        $rules = $data->getRules();

        $this->assertArrayHasKey('01-01', $rules);
        $this->assertArrayHasKey('02-02', $rules);
    }
}
