<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\Internal;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Internal\CalDate;
use Suzunone\DateHolidays\Internal\CalEvent;
use Suzunone\DateHolidays\Internal\Rule;
use Tests\Suzunone\DateHolidays\InvokeTrait;

/**
 * RuleTest tests.
 *
 * private InvokeTrait
 * Verifies the expected behavior.
 * - : https://www.timeanddate.com/calendar/
 */
#[CoversClass(Rule::class)]
class RuleTest extends TestCase
{
    use InvokeTrait;

    /**
     * Add the expected value.
     *
     * @param array<array{year: int, month: int, day: int}> $dates
     */
    private function makeEvent(array $dates): CalEvent
    {
        $event = new CalEvent(null);
        foreach ($dates as $d) {
            $cd = new CalDate($d);
            $event->dates[] = $cd;
        }

        return $event;
    }

    // =========================================================================
    // resolve
    // =========================================================================

    /**
     * Rule behavior.
     */
    public function test_resolve_dispatches_time_rule(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 1]]);
        $rule = new Rule($event);

        $result = $rule->resolve(['rule' => 'time', 'hour' => 9, 'minute' => 30]);

        $this->assertSame($rule, $result);
        $this->assertSame(9, $event->dates[0]->hour);
        $this->assertSame(30, $event->dates[0]->minute);
    }

    /**
     * resolve modifier setModifier
     */
    public function test_resolve_sets_modifier(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 1]]);
        $rule = new Rule($event);

        $result = $rule->resolve(['modifier' => 'substitutes']);

        $this->assertSame($rule, $result);
        $modifier = $this->invokeGetProperty($rule, 'modifier');
        $this->assertSame('substitutes', $modifier);
    }

    /**
     * Rule behavior.
     */
    public function test_resolve_bridge_returns_true(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 1]]);
        $rule = new Rule($event);
        $result = $rule->resolve(['rule' => 'bridge']);

        $this->assertTrue($result);
    }

    /**
     * Rule behavior.
     */
    public function test_resolve_ruleIfHoliday_returns_true(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 1]]);
        $rule = new Rule($event);
        $result = $rule->resolve(['rule' => 'ruleIfHoliday']);

        $this->assertTrue($result);
    }

    /**
     * Rule behavior.
     */
    public function test_resolve_unknown_rule_is_ignored(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 1]]);
        $rule = new Rule($event);
        $result = $rule->resolve(['rule' => 'nonExistentRule']);

        $this->assertSame($rule, $result);
    }

    // =========================================================================
    // setEvent / getEvent
    // =========================================================================

    /**
     * setEvent getEvent
     */
    public function test_setEvent_getEvent(): void
    {
        $event1 = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 1]]);
        $event2 = $this->makeEvent([['year' => 2024, 'month' => 12, 'day' => 25]]);
        $rule = new Rule($event1);

        $returned = $rule->setEvent($event2);

        $this->assertSame($rule, $returned); // fluent interface
        $this->assertSame($event2, $rule->getEvent());
    }

    // =========================================================================
    // setModifier / private modifier
    // =========================================================================

    /**
     * setModifier modifier
     */
    public function test_setModifier(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 1]]);
        $rule = new Rule($event);
        $rule->setModifier('and');

        $modifier = $this->invokeGetProperty($rule, 'modifier');
        $this->assertSame('and', $modifier);
    }

    // =========================================================================
    // dateDir
    // =========================================================================

    /**
     * Monday case.
     *
     * Sunday case.
     */
    public function test_dateDir_next_monday(): void
    {
        // Sunday case.
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 7]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateDir',
            'count' => 1,
            'weekday' => 'monday',
            'direction' => 'next',
            'omit' => [],
        ]);

        $this->assertSame(8, $event->dates[0]->day);
    }

    /**
     * Friday case.
     *
     * Sunday case.
     */
    public function test_dateDir_before_friday(): void
    {
        // Sunday case.
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 7]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateDir',
            'count' => 1,
            'weekday' => 'friday',
            'direction' => 'before',
            'omit' => [],
        ]);

        $this->assertSame(5, $event->dates[0]->day);
    }

    /**
     * dateDir weekday='day' after
     *
     * Weekend handling.
     */
    public function test_dateDir_day_after(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 7]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateDir',
            'count' => 1,
            'weekday' => 'day',
            'direction' => 'after',
            'omit' => [],
        ]);

        $this->assertSame(8, $event->dates[0]->day);
    }

    /**
     * dateDir weekday='day' before
     *
     * : 2024-01-07 - 1 day = 2024-01-06
     */
    public function test_dateDir_day_before(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 7]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateDir',
            'count' => 1,
            'weekday' => 'day',
            'direction' => 'before',
            'omit' => [],
        ]);

        $this->assertSame(6, $event->dates[0]->day);
    }

    /**
     * dateDir previous
     *
     * Sunday case.
     */
    public function test_dateDir_previous(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 7]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateDir',
            'count' => 1,
            'weekday' => 'friday',
            'direction' => 'previous',
            'omit' => [],
        ]);

        $this->assertSame(5, $event->dates[0]->day);
    }

    /**
     * dateDir before 1
     *
     * Monday case.
     */
    public function test_dateDir_same_weekday_before(): void
    {
        // Monday case.
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 1]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateDir',
            'count' => 1,
            'weekday' => 'monday',
            'direction' => 'before',
            'omit' => [],
        ]);

        $this->assertSame(2023, $event->dates[0]->year);
        $this->assertSame(12, $event->dates[0]->month);
        $this->assertSame(25, $event->dates[0]->day);
    }

    // =========================================================================
    // dateIfThen
    // =========================================================================

    /**
     * Holiday behavior.
     *
     * Sunday case.
     */
    public function test_dateIfThen_sunday_to_monday(): void
    {
        // Sunday case.
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 7]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateIfThen',
            'if' => ['sunday'],
            'direction' => 'next',
            'then' => 'monday',
            'rules' => [],
        ]);

        $this->assertSame(8, $event->dates[0]->day);
        $this->assertTrue($event->dates[0]->_lock);
    }

    /**
     * Date handling.
     */
    public function test_dateIfThen_locked_date_not_changed(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 7]]);
        $event->dates[0]->_lock = true;
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateIfThen',
            'if' => ['sunday'],
            'direction' => 'next',
            'then' => 'monday',
            'rules' => [],
        ]);

        // Verifies the expected behavior.
        $this->assertSame(7, $event->dates[0]->day);
    }

    /**
     * dateIfThen substitutes substitute
     */
    public function test_dateIfThen_with_substitutes_modifier(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 7]]);
        $rule = new Rule($event);
        $rule->setModifier('substitutes');

        $rule->resolve([
            'rule' => 'dateIfThen',
            'if' => ['sunday'],
            'direction' => 'next',
            'then' => 'monday',
            'rules' => [],
        ]);

        $this->assertTrue($event->dates[0]->substitute);
    }

    /**
     * Date handling.
     */
    public function test_dateIfThen_with_and_modifier(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 7]]);
        $rule = new Rule($event);
        $rule->setModifier('and');

        $rule->resolve([
            'rule' => 'dateIfThen',
            'if' => ['sunday'],
            'direction' => 'next',
            'then' => 'monday',
            'rules' => [],
        ]);

        // Date handling.
        $this->assertCount(2, $event->dates);
        $this->assertSame(7, $event->dates[0]->day); // Sunday case.
        $this->assertSame(8, $event->dates[1]->day); // Monday case.
        $this->assertTrue($event->dates[1]->substitute);
    }

    /**
     * dateIfThen substitutes modifier _filter=true
     */
    public function test_dateIfThen_substitutes_non_matching_filtered(): void
    {
        // Monday case.
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 1]]);
        $rule = new Rule($event);
        $rule->setModifier('substitutes');

        $rule->resolve([
            'rule' => 'dateIfThen',
            'if' => ['sunday'],
            'direction' => 'next',
            'then' => 'monday',
            'rules' => [],
        ]);

        $this->assertTrue($event->dates[0]->_filter);
    }

    /**
     * Rule behavior.
     */
    public function test_dateIfThen_sub_rules_time_and_duration(): void
    {
        // Sunday case.
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 7]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateIfThen',
            'if' => ['sunday'],
            'direction' => 'next',
            'then' => 'monday',
            'rules' => [
                ['rule' => 'time', 'hour' => 10, 'minute' => 30],
                ['rule' => 'duration', 'duration' => 48],
            ],
        ]);

        $this->assertSame(10, $event->dates[0]->hour);
        $this->assertSame(30, $event->dates[0]->minute);
        $this->assertSame(48, $event->dates[0]->duration);
    }

    /**
     * Date handling.
     */
    public function test_dateIfThen_null_then(): void
    {
        // Sunday case.
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 7]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateIfThen',
            'if' => ['sunday'],
            'direction' => 'next',
            'then' => null,
            'rules' => [],
        ]);

        // then=null _filter
        $this->assertSame(7, $event->dates[0]->day);
    }

    /**
     * dateIfThen previous
     *
     * Sunday case.
     */
    public function test_dateIfThen_previous_direction(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 7]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateIfThen',
            'if' => ['sunday'],
            'direction' => 'previous',
            'then' => 'saturday',
            'rules' => [],
        ]);

        $this->assertSame(6, $event->dates[0]->day);
    }

    /**
     * dateIfThen next that already IS the target day moves +7
     *
     * Monday case.
     */
    public function test_dateIfThen_next_same_weekday(): void
    {
        // Monday case.
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 8]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateIfThen',
            'if' => ['monday'],
            'direction' => 'next',
            'then' => 'monday',
            'rules' => [],
        ]);

        $this->assertSame(15, $event->dates[0]->day);
    }

    // =========================================================================
    // weekday
    // =========================================================================

    /**
     * Rule behavior.
     *
     * Monday case.
     */
    public function test_weekday_filters_matching(): void
    {
        $event = $this->makeEvent([
            ['year' => 2024, 'month' => 1, 'day' => 1], // Monday case.
            ['year' => 2024, 'month' => 1, 'day' => 7], // Sunday case.
        ]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'weekday',
            'if' => ['monday'],
            'not' => false,
        ]);

        $this->assertCount(1, $event->dates);
        $this->assertSame(1, $event->dates[0]->day);
    }

    /**
     * Rule behavior.
     */
    public function test_weekday_filters_not_matching(): void
    {
        $event = $this->makeEvent([
            ['year' => 2024, 'month' => 1, 'day' => 1], // Monday case.
            ['year' => 2024, 'month' => 1, 'day' => 7], // Sunday case.
        ]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'weekday',
            'if' => ['monday'],
            'not' => true,
        ]);

        $this->assertCount(1, $event->dates);
        $this->assertSame(7, $event->dates[0]->day);
    }

    // =========================================================================
    // time
    // =========================================================================

    /**
     * Rule behavior.
     */
    public function test_time_sets_time_on_all_dates(): void
    {
        $event = $this->makeEvent([
            ['year' => 2024, 'month' => 1, 'day' => 1],
            ['year' => 2024, 'month' => 12, 'day' => 25],
        ]);
        $rule = new Rule($event);

        $rule->resolve(['rule' => 'time', 'hour' => 18, 'minute' => 0]);

        $this->assertSame(18, $event->dates[0]->hour);
        $this->assertSame(18, $event->dates[1]->hour);
    }

    // =========================================================================
    // duration
    // =========================================================================

    /**
     * Rule behavior.
     */
    public function test_duration_sets_duration_on_all_dates(): void
    {
        $event = $this->makeEvent([
            ['year' => 2024, 'month' => 1, 'day' => 1],
            ['year' => 2024, 'month' => 12, 'day' => 25],
        ]);
        $rule = new Rule($event);

        $rule->resolve(['rule' => 'duration', 'duration' => 48]);

        $this->assertSame(48, $event->dates[0]->duration);
        $this->assertSame(48, $event->dates[1]->duration);
    }

    // =========================================================================
    // activeFrom / activeTo
    // =========================================================================

    /**
     * Rule behavior.
     */
    public function test_activeFrom_sets_active_from(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 1]]);
        $rule = new Rule($event);

        $rule->resolve(['rule' => 'activeFrom', 'year' => 2020, 'month' => 1, 'day' => 1]);

        $this->assertNotNull($event->active);
        $this->assertCount(1, $event->active);
        $this->assertArrayHasKey('from', $event->active[0]);
    }

    /**
     * Rule behavior.
     */
    public function test_activeTo_sets_active_to(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 1]]);
        $rule = new Rule($event);

        // Set from first.
        $rule->resolve(['rule' => 'activeFrom', 'year' => 2020, 'month' => 1, 'day' => 1]);
        // Set to next.
        $rule->resolve(['rule' => 'activeTo', 'year' => 2025, 'month' => 12, 'day' => 31]);

        $this->assertArrayHasKey('to', $event->active[0]);
    }

    // =========================================================================
    // year
    // =========================================================================

    /**
     * Rule behavior.
     *
     * Leap-month or leap-year handling.
     */
    public function test_year_leap_year_filter(): void
    {
        $event = $this->makeEvent([
            ['year' => 2024, 'month' => 1, 'day' => 1], // Leap-month or leap-year handling.
            ['year' => 2023, 'month' => 1, 'day' => 1], // Leap-month or leap-year handling.
        ]);
        $rule = new Rule($event);

        $rule->resolve(['rule' => 'year', 'cardinality' => 'leap', 'every' => null, 'since' => null]);

        $this->assertCount(1, $event->dates);
        $this->assertSame(2024, $event->dates[0]->year);
    }

    /**
     * Rule behavior.
     */
    public function test_year_non_leap_year_filter(): void
    {
        $event = $this->makeEvent([
            ['year' => 2024, 'month' => 1, 'day' => 1], // Leap-month or leap-year handling.
            ['year' => 2023, 'month' => 1, 'day' => 1], // Leap-month or leap-year handling.
        ]);
        $rule = new Rule($event);

        $rule->resolve(['rule' => 'year', 'cardinality' => 'non-leap', 'every' => null, 'since' => null]);

        $this->assertCount(1, $event->dates);
        $this->assertSame(2023, $event->dates[0]->year);
    }

    /**
     * Rule behavior.
     *
     * Rule behavior.
     * Odd-year case.
     */
    public function test_year_even_cardinality(): void
    {
        $event = $this->makeEvent([
            ['year' => 2024, 'month' => 1, 'day' => 1], // Even-year case.
            ['year' => 2023, 'month' => 1, 'day' => 1], // Odd-year case.
        ]);
        $rule = new Rule($event);

        $rule->resolve(['rule' => 'year', 'cardinality' => 'even', 'every' => null, 'since' => null]);

        // Even-year case.
        // 2024: (2024+1)%2 = 1 !== 0 -> true
        // Filter out the expected value.
        $this->assertCount(1, $event->dates);
        $this->assertSame(2024, $event->dates[0]->year);
    }

    /**
     * Rule behavior.
     */
    public function test_year_odd_cardinality(): void
    {
        $event = $this->makeEvent([
            ['year' => 2024, 'month' => 1, 'day' => 1], // Even-year case.
            ['year' => 2023, 'month' => 1, 'day' => 1], // Odd-year case.
        ]);
        $rule = new Rule($event);

        $rule->resolve(['rule' => 'year', 'cardinality' => 'odd', 'every' => null, 'since' => null]);

        // Odd-year case.
        $this->assertCount(1, $event->dates);
        $this->assertSame(2023, $event->dates[0]->year);
    }

    /**
     * Rule behavior.
     *
     * every=4, since=2000 -> 2000, 2004, 2008, 2012, 2016, 2020, 2024...
     */
    public function test_year_every_since_filter(): void
    {
        $event = $this->makeEvent([
            ['year' => 2024, 'month' => 1, 'day' => 1], // Verifies the expected behavior.
            ['year' => 2023, 'month' => 1, 'day' => 1], // Filter out the expected value.
        ]);
        $rule = new Rule($event);

        $rule->resolve(['rule' => 'year', 'cardinality' => null, 'every' => 4, 'since' => 2000]);

        $this->assertCount(1, $event->dates);
        $this->assertSame(2024, $event->dates[0]->year);
    }

    /**
     * Rule behavior.
     */
    public function test_year_null_cardinality_null_every_excludes_all(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 1]]);
        $rule = new Rule($event);

        $rule->resolve(['rule' => 'year', 'cardinality' => null, 'every' => null, 'since' => null]);

        $this->assertCount(0, $event->dates);
    }

    /**
     * Rule behavior.
     */
    public function test_year_unknown_cardinality_excludes_all(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 1]]);
        $rule = new Rule($event);

        $rule->resolve(['rule' => 'year', 'cardinality' => 'unknown_cardinality', 'every' => null, 'since' => null]);

        $this->assertCount(0, $event->dates);
    }

    // =========================================================================
    // bridge
    // =========================================================================

    /**
     * Rule behavior.
     */
    public function test_bridge_returns_true(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 1]]);
        $rule = new Rule($event);
        $result = $rule->resolve(['rule' => 'bridge']);

        $this->assertTrue($result);
    }

    // =========================================================================
    // dateDir with omit
    // =========================================================================

    /**
     * dateDir omit
     *
     * Monday case.
     * Monday case.
     */
    public function test_dateDir_with_omit(): void
    {
        // Friday case.
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 5]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateDir',
            'count' => 1,
            'weekday' => 'day',
            'direction' => 'after',
            'omit' => ['saturday', 'sunday'],
        ]);

        // Monday case.
        $this->assertGreaterThanOrEqual(8, $event->dates[0]->day); // Monday case.
    }

    // =========================================================================
    // dateDir - weekday='day' direction='before' (line 156)
    // =========================================================================

    /**
     * dateDir weekday='day', direction='before' line 156
     *
     * Friday case.
     */
    public function test_dateDir_day_direction_before(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 5]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateDir',
            'count' => 1,
            'weekday' => 'day',
            'direction' => 'before',
        ]);

        // Verifies the expected behavior.
        $this->assertSame(4, $event->dates[0]->day);
    }

    /**
     * dateDir weekday='day', direction='before', omit line 163-165
     *
     * Monday case.
     */
    public function test_dateDir_day_direction_before_with_omit(): void
    {
        // Monday case.
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 8]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateDir',
            'count' => 1,
            'weekday' => 'day',
            'direction' => 'before',
            'omit' => ['saturday', 'sunday'],
        ]);

        // Monday case.
        $this->assertSame(5, $event->dates[0]->day);
    }

    // =========================================================================
    // dateIfThen - $date->_filter = false reset (line 228)
    // =========================================================================

    /**
     * Rule behavior.
     *
     * Sunday case.
     */
    public function test_dateIfThen_sunday_to_next_monday(): void
    {
        // Sunday case.
        $event = $this->makeEvent([['year' => 2023, 'month' => 1, 'day' => 1]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateIfThen',
            'if' => ['sunday'],
            'direction' => 'next',
            'then' => 'monday',
            'rules' => [],
        ]);

        // Monday case.
        $this->assertSame(2, $event->dates[0]->day);
    }

    /**
     * dateDir next
     *
     * Monday case.
     */
    public function test_dateDir_next_same_weekday_moves_to_following_week(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 1]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateDir',
            'count' => 1,
            'weekday' => 'monday',
            'direction' => 'next',
            'omit' => [],
        ]);

        $this->assertSame(8, $event->dates[0]->day);
    }

    /**
     * dateIfThen previous
     *
     * Monday case.
     */
    public function test_dateIfThen_previous_same_weekday_moves_to_previous_week(): void
    {
        $event = $this->makeEvent([['year' => 2024, 'month' => 1, 'day' => 1]]);
        $rule = new Rule($event);

        $rule->resolve([
            'rule' => 'dateIfThen',
            'if' => ['monday'],
            'direction' => 'previous',
            'then' => 'monday',
            'rules' => [],
        ]);

        $this->assertSame(2023, $event->dates[0]->year);
        $this->assertSame(12, $event->dates[0]->month);
        $this->assertSame(25, $event->dates[0]->day);
    }
}
