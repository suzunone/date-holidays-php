<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\HolidayRule;
use Suzunone\DateHolidays\Holidays;

/**
 * HolidaysTest tests.
 *
 * Verifies the expected behavior.
 * Holiday behavior.
 * Verifies the expected behavior.
 * Holiday behavior.
 */
#[CoversClass(Holidays::class)]
class HolidaysTest extends TestCase
{
    use InvokeTrait;

    // =========================================================================
    // / init
    // =========================================================================

    /**
     * Verifies the expected behavior.
     */
    public function test_construct_with_country_string(): void
    {
        $hd = new Holidays('JP');

        $this->assertInstanceOf(Holidays::class, $hd);
        $this->assertNotNull($hd->getRule('01-01'));
        $this->assertContains('jp', $hd->getLanguages());
    }

    /**
     * Verifies the expected behavior.
     */
    public function test_construct_with_array_args(): void
    {
        $hd = new Holidays(['country' => 'JP', 'languages' => 'ja']);

        $this->assertInstanceOf(Holidays::class, $hd);
        $this->assertNotNull($hd->getRule('01-01'));
        $this->assertSame('ja', $hd->getLanguages()[0]);
    }

    /**
     * state US, California
     */
    public function test_construct_with_state(): void
    {
        $hd = new Holidays('US', 'ca');

        $this->assertInstanceOf(Holidays::class, $hd);
        $this->assertNotEmpty($hd->getRules());
        $this->assertNotEmpty($hd->getHolidays(2024));
    }

    /**
     * null
     */
    public function test_construct_with_null(): void
    {
        $hd = new Holidays(null);

        $this->assertInstanceOf(Holidays::class, $hd);
        $this->assertSame([], $hd->getRules());
        $this->assertArrayHasKey('JP', $hd->getCountries('en'));
    }

    /**
     * Active-period handling.
     */
    public function test_init_returns_true_for_valid_country(): void
    {
        $hd = new Holidays();
        $result = $hd->init('JP');

        $this->assertTrue($result);
    }

    /**
     * Rule behavior.
     */
    public function test_init_returns_false_for_no_rules(): void
    {
        $hd = new Holidays();
        $result = $hd->init(null);

        $this->assertFalse($result);
    }

    /**
     * opts['languages']
     */
    public function test_init_with_languages_option(): void
    {
        $hd = new Holidays('JP', null, null, ['languages' => 'ja']);

        $langs = $hd->getLanguages();
        $this->assertContains('ja', $langs);
    }

    /**
     * Timezone handling.
     */
    public function test_init_with_timezone_option(): void
    {
        $hd = new Holidays('JP', null, null, ['timezone' => 'UTC']);

        $result = $hd->isHoliday('2024-01-01 00:30:00 UTC');

        $this->assertIsArray($result);
        $this->assertSame('UTC', $result[0]['start']->getTimezone()->getName());
        $this->assertSame('2024-01-01 00:00:00', $result[0]['start']->format('Y-m-d H:i:s'));
    }

    // =========================================================================
    // getHolidays
    // =========================================================================

    /**
     * Holiday behavior.
     *
     * : https://www8.cao.go.jp/chosei/shukujitsu/gaiyou.html
     */
    public function test_getHolidays_jp_2024_contains_new_year(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->getHolidays(2024);

        $this->assertIsArray($result);
        $this->assertNotEmpty($result);

        // Verifies the expected behavior.
        $dates = array_column($result, 'date');
        $this->assertContains('2024-01-01 00:00:00', $dates);
    }

    /**
     * getHolidays
     */
    public function test_getHolidays_result_has_required_keys(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->getHolidays(2024);

        $this->assertNotEmpty($result);
        $first = $result[0];
        $this->assertArrayHasKey('date', $first);
        $this->assertArrayHasKey('start', $first);
        $this->assertArrayHasKey('end', $first);
        $this->assertArrayHasKey('name', $first);
        $this->assertArrayHasKey('type', $first);
    }

    /**
     * getHolidays DateTimeInterface
     */
    public function test_getHolidays_with_datetime(): void
    {
        $hd = new Holidays('JP');
        $dt = new \DateTimeImmutable('2024-06-01');
        $result = $hd->getHolidays($dt);

        $this->assertIsArray($result);
        $this->assertNotEmpty($result);
    }

    /**
     * getHolidays null
     */
    public function test_getHolidays_with_null_uses_current_year(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->getHolidays(null);

        $this->assertIsArray($result);
    }

    /**
     * getHolidays
     */
    public function test_getHolidays_with_string_year(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->getHolidays('2024');

        $this->assertIsArray($result);
        $this->assertNotEmpty($result);
    }

    /**
     * getHolidays language
     */
    public function test_getHolidays_with_language(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->getHolidays(2024, 'ja');

        $this->assertNotEmpty($result);
        // Verifies the expected behavior.
        $this->assertIsString($result[0]['name']);
    }

    // =========================================================================
    // isHoliday
    // =========================================================================

    /**
     * Holiday behavior.
     *
     * : 2024-01-01 JP public holiday
     */
    public function test_isHoliday_returns_array_for_holiday(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->isHoliday(new \DateTime('2024-01-01 00:30:00'));

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
        $this->assertSame('2024-01-01 00:00:00', $result[0]['date']);
        $this->assertSame('元日', $result[0]['name']);
        $this->assertSame('public', $result[0]['type']);
        $this->assertSame('2024-01-01 09:00:00', $result[0]['start']->format('Y-m-d H:i:s'));
        $this->assertSame('Asia/Tokyo', $result[0]['start']->getTimezone()->getName());
    }

    /**
     * Holiday behavior.
     */
    public function test_isHoliday_returns_false_for_non_holiday(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->isHoliday(new \DateTime('2024-01-10 00:30:00')); // Verifies the expected behavior.

        $this->assertFalse($result);
    }

    /**
     * Date handling.
     */
    public function test_isHoliday_with_string_date(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->isHoliday('2024-01-01 00:30:00');

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
        $this->assertSame('2024-01-01 00:00:00', $result[0]['date']);
        $this->assertSame('元日', $result[0]['name']);
    }

    /**
     * isHoliday null
     */
    public function test_isHoliday_with_null(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->isHoliday(null);

        // Holiday behavior.
        $this->assertTrue(is_array($result) || $result === false);

        if (is_array($result)) {
            $this->assertNotEmpty($result);
            $this->assertArrayHasKey('date', $result[0]);
            $this->assertArrayHasKey('name', $result[0]);
            $this->assertArrayHasKey('type', $result[0]);
        }
    }

    // =========================================================================
    // setHoliday / unsetHoliday
    // =========================================================================

    /**
     * Holiday behavior.
     */
    public function test_setHoliday_adds_custom_holiday(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->setHoliday('03-15', ['name' => ['ja' => 'カスタム記念日', 'en' => 'Custom Day'], 'type' => 'public']);

        $this->assertTrue($result);

        $holidays = $hd->getHolidays(2024);
        $dates = array_column($holidays, 'date');
        $this->assertContains('2024-03-15 00:00:00', $dates);
    }

    /**
     * setHoliday string opts
     */
    public function test_setHoliday_with_string_opts(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->setHoliday('03-16', 'Custom Holiday Name');

        $this->assertTrue($result);

        $holidays = $hd->getHolidays(2024);
        $matches = array_values(array_filter($holidays, fn ($h) => $h['date'] === '2024-03-16 00:00:00'));
        $this->assertCount(1, $matches);
        $this->assertSame('Custom Holiday Name', $matches[0]['name']);
        $this->assertSame('public', $matches[0]['type']);
    }

    /**
     * Rule behavior.
     */
    public function test_setHoliday_with_false_disables_rule(): void
    {
        $hd = new Holidays('JP');

        // Rule behavior.
        $rules = $hd->getRules();
        $this->assertNotEmpty($rules);

        // Disabled-period handling.
        $result = $hd->setHoliday('01-01', false);
        $this->assertTrue($result);

        // Disabled-period handling.
        $holidays = $hd->getHolidays(2024);
        $dates = array_column($holidays, 'date');
        $this->assertNotContains('2024-01-01 00:00:00', $dates);
    }

    /**
     * Rule behavior.
     */
    public function test_setHoliday_false_nonexistent_rule_returns_false(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->setHoliday('nonexistent-rule', false);

        $this->assertFalse($result);
    }

    /**
     * Convert the value.
     */
    public function test_setHoliday_with_active_option(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->setHoliday('06-01', [
            'name' => ['en' => 'Test Holiday'],
            'type' => 'public',
            'active' => [['from' => '2020-01-01', 'to' => '2030-12-31']],
        ]);

        $this->assertTrue($result);

        $holidays = $hd->getHolidays(2024);
        $matches = array_values(array_filter($holidays, fn ($h) => $h['date'] === '2024-06-01 00:00:00'));
        $this->assertCount(1, $matches);
        $this->assertSame('Test Holiday', $matches[0]['name']);
        $this->assertSame('public', $matches[0]['type']);
    }

    /**
     * setHoliday active TypeError
     */
    public function test_setHoliday_active_non_array_throws(): void
    {
        $hd = new Holidays('JP');

        $this->expectException(\TypeError::class);
        $hd->setHoliday('06-02', [
            'name' => ['en' => 'Test'],
            'type' => 'public',
            'active' => 'not-an-array',
        ]);
    }

    /**
     * setHoliday active from to TypeError
     */
    public function test_setHoliday_active_without_from_or_to_throws(): void
    {
        $hd = new Holidays('JP');

        $this->expectException(\TypeError::class);
        $hd->setHoliday('06-03', [
            'name' => ['en' => 'Test'],
            'type' => 'public',
            'active' => [['neither' => 'from nor to']],
        ]);
    }

    /**
     * Rule behavior.
     */
    public function test_setHoliday_invalid_type_returns_false(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->setHoliday('07-01', [
            'name' => ['en' => 'Test'],
            'type' => 'invalid_type',
        ]);

        $this->assertFalse($result);
    }

    // =========================================================================
    // setRule / unsetRule
    // =========================================================================

    /**
     * Add the expected value.
     */
    public function test_setRule_with_holiday_rule_object(): void
    {
        $hd = new Holidays('JP');
        $rule = new HolidayRule([
            'rule' => '08-15',
            'name' => ['en' => 'Test Day'],
            'type' => 'public',
        ]);

        $result = $hd->setRule($rule);
        $this->assertTrue($result);

        $holidays = $hd->getHolidays(2024);
        $matches = array_values(array_filter($holidays, fn ($h) => $h['date'] === '2024-08-15 00:00:00'));
        $this->assertCount(1, $matches);
        $this->assertSame('Test Day', $matches[0]['name']);
        $this->assertSame('public', $matches[0]['type']);
    }

    /**
     * setRule
     */
    public function test_setRule_with_array(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->setRule([
            'rule' => '08-16',
            'name' => ['en' => 'Array Rule Test'],
            'type' => 'public',
        ]);

        $this->assertTrue($result);

        $holidays = $hd->getHolidays(2024);
        $matches = array_values(array_filter($holidays, fn ($h) => $h['date'] === '2024-08-16 00:00:00'));
        $this->assertCount(1, $matches);
        $this->assertSame('Array Rule Test', $matches[0]['name']);
        $this->assertSame('public', $matches[0]['type']);
    }

    /**
     * Rule behavior.
     */
    public function test_unsetRule_removes_holiday(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->unsetRule('01-01');

        $this->assertTrue($result);

        $holidays = $hd->getHolidays(2024);
        $dates = array_column($holidays, 'date');
        $this->assertNotContains('2024-01-01 00:00:00', $dates);
    }

    // =========================================================================
    // getRules / getRule
    // =========================================================================

    /**
     * Return the expected value.
     */
    public function test_getRules_returns_holiday_rules(): void
    {
        $hd = new Holidays('JP');
        $rules = $hd->getRules();

        $this->assertIsArray($rules);
        $this->assertNotEmpty($rules);
        $this->assertInstanceOf(HolidayRule::class, $rules[0]);
    }

    /**
     * Rule behavior.
     */
    public function test_getRule_returns_specific_rule(): void
    {
        $hd = new Holidays('JP');
        $rule = $hd->getRule('01-01');

        $this->assertInstanceOf(HolidayRule::class, $rule);
    }

    /**
     * Rule behavior.
     */
    public function test_getRule_returns_null_for_unknown_rule(): void
    {
        $hd = new Holidays('JP');
        $rule = $hd->getRule('nonexistent-rule-xyz');

        $this->assertNull($rule);
    }

    // =========================================================================
    // getCountries / getStates / getRegions
    // =========================================================================

    /**
     * Return the expected value.
     */
    public function test_getCountries(): void
    {
        $hd = new Holidays('JP');
        $countries = $hd->getCountries();

        $this->assertIsArray($countries);
        $this->assertNotEmpty($countries);
        $this->assertArrayHasKey('JP', $countries);
    }

    /**
     * Return the expected value.
     */
    public function test_getStates_us(): void
    {
        $hd = new Holidays('US');
        $states = $hd->getStates('US');

        $this->assertIsArray($states);
        $this->assertNotEmpty($states);
    }

    /**
     * Return the expected value.
     */
    public function test_getRegions_us_ca(): void
    {
        $hd = new Holidays('US', 'ca');
        $regions = $hd->getRegions('US', 'ca');

        $this->assertIsArray($regions);
    }

    // =========================================================================
    // query
    // =========================================================================

    /**
     * Return the expected value.
     */
    public function test_query_null_returns_countries(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->query(null);

        $this->assertIsArray($result);
        $this->assertNotEmpty($result);
    }

    /**
     * Return the expected value.
     */
    public function test_query_country_returns_states(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->query('US');

        $this->assertIsArray($result);
    }

    /**
     * Return the expected value.
     */
    public function test_query_country_state_returns_regions(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->query('US', 'ca');

        $this->assertIsArray($result);
    }

    // =========================================================================
    // setTimezone / getTimezones
    // =========================================================================

    /**
     * setTimezone getTimezones
     */
    public function test_setTimezone_and_getTimezones(): void
    {
        $hd = new Holidays('JP');
        $hd->setTimezone('UTC');

        $timezones = $hd->getTimezones();
        $this->assertIsArray($timezones);
    }

    // =========================================================================
    // setLanguages / getLanguages
    // =========================================================================

    /**
     * setLanguages
     */
    public function test_setLanguages_string(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->setLanguages('fr');

        $this->assertContains('fr', $result);
        $this->assertContains('fr', $hd->getLanguages());
    }

    /**
     * setLanguages
     */
    public function test_setLanguages_array(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->setLanguages(['fr', 'de']);

        $this->assertContains('fr', $result);
        $this->assertContains('de', $result);
    }

    /**
     * setLanguages(null) 'en'
     */
    public function test_setLanguages_null_includes_en(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->setLanguages(null);

        $this->assertContains('en', $result);
    }

    /**
     * Deduplication behavior.
     */
    public function test_setLanguages_deduplicates(): void
    {
        $hd = new Holidays();
        $result = $hd->setLanguages(['en', 'en', 'fr']);

        // Deduplication behavior.
        $this->assertCount(count(array_unique($result)), $result);
    }

    // =========================================================================
    // getDayOff
    // =========================================================================

    /**
     * Return the expected value.
     */
    public function test_getDayOff_jp(): void
    {
        $hd = new Holidays('JP');
        $dayOff = $hd->getDayOff();

        $this->assertIsString($dayOff);
    }

    /**
     * Return the expected value.
     */
    public function test_getDayOff_no_country_returns_null(): void
    {
        $hd = new Holidays(null);
        $dayOff = $hd->getDayOff();

        $this->assertNull($dayOff);
    }

    // =========================================================================
    // resolveDataDir
    // =========================================================================

    /**
     * dataDir
     * Load data.
     */
    public function test_init_with_invalid_datadir_returns_empty(): void
    {
        $hd = new Holidays('JP', null, null, ['dataDir' => '/nonexistent/path/to/yaml']);
        $result = $hd->getHolidays(2024);

        // Verifies the expected behavior.
        $this->assertSame([], $result);
    }

    // =========================================================================
    // setHoliday - unparseable rule (line 189, 191)
    // =========================================================================

    /**
     * Rule behavior.
     *
     * DateFn fn->ok = false
     */
    public function test_setHoliday_unparseable_rule_returns_false(): void
    {
        $hd = new Holidays('JP');
        $result = $hd->setHoliday('unparseable rule !!!', ['name' => ['en' => 'X'], 'type' => 'public']);

        $this->assertFalse($result);
    }

    // =========================================================================
    // isHoliday - timezone (line 281)
    // =========================================================================

    /**
     * Timezone handling.
     */
    public function test_isHoliday_with_timezone(): void
    {
        $hd = new Holidays('JP', null, null, ['timezone' => 'Asia/Tokyo']);
        $result = $hd->isHoliday('2024-01-01 10:00:00');

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
        $this->assertSame('2024-01-01 00:00:00', $result[0]['date']);
        $this->assertSame('元日', $result[0]['name']);
        $this->assertSame('2024-01-01 09:00:00', $result[0]['start']->format('Y-m-d H:i:s'));
        $this->assertSame('Asia/Tokyo', $result[0]['start']->getTimezone()->getName());
    }

    // =========================================================================
    // getHolidays - active filter with `to` only (line 542)
    // =========================================================================

    /**
     * Holiday behavior.
     */
    public function test_getHolidays_active_to_only_in_range(): void
    {
        $hd = new Holidays('JP');
        $hd->setHoliday('03-15', [
            'name' => ['en' => 'X'],
            'type' => 'public',
            'active' => [['to' => '2030-01-01']],
        ]);

        $result = $hd->getHolidays(2025);
        $dates = array_column($result, 'date');
        $this->assertContains('2025-03-15 00:00:00', $dates);
    }

    /**
     * Holiday behavior.
     */
    public function test_getHolidays_active_to_only_out_of_range(): void
    {
        $hd = new Holidays('JP');
        $hd->setHoliday('03-15', [
            'name' => ['en' => 'X'],
            'type' => 'public',
            'active' => [['to' => '2030-01-01']],
        ]);

        $result = $hd->getHolidays(2031);
        $dates = array_column($result, 'date');
        $this->assertNotContains('2031-03-15 00:00:00', $dates);
    }

    /**
     * Holiday behavior.
     */
    public function test_getHolidays_active_from_only_out_of_range(): void
    {
        $hd = new Holidays(null, null, null, ['languages' => ['en']]);
        $result = $hd->setHoliday('03-15', [
            'name' => ['en' => 'Future Holiday'],
            'type' => 'public',
            'active' => [['from' => '2030-01-01']],
        ]);

        $this->assertTrue($result);
        $this->assertSame([], $hd->getHolidays(2025));
    }

    // =========================================================================
    // getHolidays - active filter returns false (line 547)
    // =========================================================================

    /**
     * Holiday behavior.
     */
    public function test_getHolidays_active_expired_returns_nothing(): void
    {
        $hd = new Holidays(null); // Rule behavior.
        $hd->setHoliday('03-22', [
            'name' => ['en' => 'OldHoliday'],
            'type' => 'public',
            'active' => [['from' => '2000-01-01', 'to' => '2020-12-31']],
        ]);

        $result = $hd->getHolidays(2025);
        $dates = array_column($result, 'date');
        $this->assertNotContains('2025-03-22 00:00:00', $dates);
        $this->assertEmpty($dates);
    }

    // =========================================================================
    // getHolidays - translate fallback (line 604)
    // =========================================================================

    /**
     * Fallback behavior.
     */
    public function test_getHolidays_translate_fallback_to_first_name(): void
    {
        $hd = new Holidays('JP', null, null, ['languages' => ['xx']]);
        $result = $hd->getHolidays(2024);

        $this->assertNotEmpty($result);
        // name
        $this->assertIsString($result[0]['name']);
        $this->assertNotEmpty($result[0]['name']);
    }

    /**
     * Timezone handling.
     */
    public function test_isHoliday_without_timezone_uses_date_directly(): void
    {
        $hd = new Holidays('JP');
        $hd->setTimezone(null);
        $result = $hd->isHoliday('2024-01-01 00:30:00');

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
        $this->assertSame('2024-01-01 00:00:00', $result[0]['date']);
        $this->assertSame('元日', $result[0]['name']);
        $this->assertSame('UTC', $result[0]['start']->getTimezone()->getName());
        $this->assertSame('2024-01-01 00:00:00', $result[0]['start']->format('Y-m-d H:i:s'));
    }

    /**
     * Rule behavior.
     */
    public function test_isHoliday_skips_disabled_rule(): void
    {
        $hd = new Holidays('JP');
        $hd->setHoliday('01-01', false);
        $result = $hd->isHoliday('2024-01-01 00:30:00');

        $this->assertFalse($result);
    }

    /**
     * Holiday behavior.
     */
    public function test_getHolidays_sorts_same_day_by_type_priority(): void
    {
        $hd = new Holidays(null, null, null, ['languages' => ['en']]);
        $hd->setHoliday('05-01', ['name' => ['en' => 'May Day Observance'], 'type' => 'observance']);
        $hd->setHoliday('05-01 00:00', ['name' => ['en' => 'May Day'], 'type' => 'public']);

        $result = $hd->getHolidays(2024);

        $this->assertCount(2, $result);
        $this->assertSame('May Day', $result[0]['name']);
        $this->assertSame('public', $result[0]['type']);
        $this->assertSame('May Day Observance', $result[1]['name']);
        $this->assertSame('observance', $result[1]['type']);
    }

    /**
     * Rule behavior.
     */
    public function test_getHolidays_sorts_same_day_same_type_by_rule_shape(): void
    {
        $hd = new Holidays(null, null, null, ['languages' => ['en']]);
        $hd->setHoliday('01-02', ['name' => ['en' => 'Second Day'], 'type' => 'public']);
        $hd->setHoliday(
            'substitutes 01-01 if sunday then next monday',
            ['name' => ['en' => 'New Year Substitute'], 'type' => 'public', 'substitute' => true]
        );

        $result = $hd->getHolidays(2023);

        $this->assertCount(2, $result);
        $this->assertSame('Second Day', $result[0]['name']);
        $this->assertSame('New Year Substitute (substitute day)', $result[1]['name']);
    }

    /**
     * Rule behavior.
     */
    public function test_getHolidays_sorts_same_day_same_type_by_rule_length(): void
    {
        $hd = new Holidays(null, null, null, ['languages' => ['en']]);
        $hd->setHoliday('03-01', ['name' => ['en' => 'Short Rule'], 'type' => 'public']);
        $hd->setHoliday('03-01 00:00', ['name' => ['en' => 'Long Rule'], 'type' => 'public']);

        $result = $hd->getHolidays(2024);

        $this->assertCount(2, $result);
        $this->assertSame('Short Rule', $result[0]['name']);
        $this->assertSame('Long Rule', $result[1]['name']);
    }

    /**
     * Holiday behavior.
     */
    public function test_getHolidays_active_range_without_match_filters_date(): void
    {
        $hd = new Holidays(null, null, null, ['languages' => ['en']]);
        $hd->setHoliday('07-04', [
            'name' => ['en' => 'Independence Day'],
            'type' => 'public',
            'active' => [
                [
                    'from' => '2020-01-01',
                    'to' => '2021-01-01',
                ],
            ],
        ]);

        $this->assertSame([], $hd->getHolidays(2024));
    }

    /**
     * Date handling.
     */
    public function test_dateByRule_active_range_without_match_filters_date(): void
    {
        $hd = new Holidays(null, null, null, ['languages' => ['en']]);
        $hd->setHoliday('07-04', ['name' => ['en' => 'Independence Day'], 'type' => 'public']);

        $holidays = $this->invokeGetProperty($hd, 'holidays');
        $holidays['07-04']['active'] = [
            [
                'from' => new \DateTimeImmutable('2020-01-01 00:00:00', new \DateTimeZone('UTC')),
                'to' => new \DateTimeImmutable('2021-01-01 00:00:00', new \DateTimeZone('UTC')),
            ],
        ];
        $this->invokeSetProperty($hd, 'holidays', $holidays);

        $this->assertSame([], $this->invokeExecuteMethod($hd, 'dateByRule', [2024, '07-04']));
    }

    /**
     * Fallback behavior.
     */
    public function test_getHolidays_translate_uses_first_name_when_languages_do_not_match(): void
    {
        $hd = new Holidays(null, null, null, ['languages' => ['ja']]);
        $hd->setHoliday('01-06', ['name' => ['fr' => 'Epiphanie'], 'type' => 'public']);

        $result = $hd->getHolidays(2024, 'ja');

        $this->assertCount(1, $result);
        $this->assertSame('Epiphanie', $result[0]['name']);
    }

    /**
     * Rule behavior.
     */
    public function test_dateByRule_returns_empty_for_disabled_rule_data(): void
    {
        $hd = new Holidays('JP');
        $hd->setHoliday('01-01', false);

        $this->assertSame([], $this->invokeExecuteMethod($hd, 'dateByRule', [2024, '01-01']));
    }
}
