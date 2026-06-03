<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\Internal;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Internal\CalDate;
use Suzunone\DateHolidays\Internal\CalEvent;
use Suzunone\DateHolidays\Internal\DateFn;
use Suzunone\DateHolidays\Internal\PostRule;
use Tests\Suzunone\DateHolidays\InvokeTrait;

/**
 * PostRuleTest tests.
 *
 * private InvokeTrait
 * Verifies the expected behavior.
 * - : https://www.timeanddate.com/calendar/
 */
#[CoversClass(PostRule::class)]
#[CoversClass(CalEvent::class)]
class PostRuleTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    use InvokeTrait;

    // =========================================================================
    // Verifies the expected behavior.
    // =========================================================================

    /**
     * Date handling.
     *
     * @param int $year
     * @param int $month
     * @param int $day
     * @return CalEvent
     */
    private function makeEvent(int $year, int $month, int $day): CalEvent
    {
        $event = new CalEvent(['month' => $month, 'day' => $day]);
        $cd = new CalDate(['year' => $year, 'month' => $month, 'day' => $day]);
        $cd->setOffset(0);
        $event->dates[] = $cd;

        return $event;
    }

    // =========================================================================
    // push
    // =========================================================================

    /**
     * Add the expected value.
     */
    public function test_push_adds_event(): void
    {
        $holidays = [];
        $postRule = new PostRule('01-01', [], $holidays);
        $event = $this->makeEvent(2024, 1, 1);

        $postRule->push($event);

        $events = $this->invokeGetProperty($postRule, 'events');
        $this->assertCount(1, $events);
        $this->assertSame($event, $events[0]);
    }

    // =========================================================================
    // resolve
    // =========================================================================

    /**
     * Rule behavior.
     *
     * Holiday behavior.
     * events[0] dates
     */
    public function test_resolve_dispatches_bridge(): void
    {
        $holidays = [];
        $postRule = new PostRule('01-01', [], $holidays);
        $event = $this->makeEvent(2024, 1, 1);
        $postRule->push($event);
        // bridge events[1] events[0]
        $postRule->resolve(['rule' => 'bridge', 'type' => 'public'], 2024);

        // bridge events[1..] found count=1 found [true]
        // in_array(false, [true]) = false -> reset
        $this->assertCount(1, $event->dates);
    }

    /**
     * Rule behavior.
     */
    public function test_resolve_unknown_rule_ignored(): void
    {
        $holidays = [];
        $postRule = new PostRule('01-01', [], $holidays);
        $event = $this->makeEvent(2024, 1, 1);
        $postRule->push($event);

        // Verify the expected behavior.
        $postRule->resolve(['rule' => 'nonExistent'], 2024);
        $this->assertCount(1, $event->dates);
    }

    /**
     * Rule behavior.
     */
    public function test_resolve_no_rule_key(): void
    {
        $holidays = [];
        $postRule = new PostRule('01-01', [], $holidays);
        $event = $this->makeEvent(2024, 1, 1);
        $postRule->push($event);

        $postRule->resolve([], 2024);
        $this->assertCount(1, $event->dates);
    }

    /**
     * resolve ruleIfHoliday PostRule
     */
    public function test_resolve_dispatches_ruleIfHoliday(): void
    {
        $matchEvent = new CalEvent(['month' => 1, 'day' => 7]);
        $matchEvent->dates[] = new CalDate(['year' => 2024, 'month' => 1, 'day' => 7]);

        $matchDateFn = Mockery::mock(DateFn::class);
        $matchDateFn->ruleStr = 'other-holiday';
        $matchDateFn->event = $matchEvent;
        $matchDateFn->shouldReceive('inYear')->with(2024)->andReturnSelf();

        $holidays = [
            'other-holiday' => [
                'fn' => $matchDateFn,
                'type' => 'public',
            ],
        ];

        $postRule = new PostRule('01-07', [], $holidays);
        $event = $this->makeEvent(2024, 1, 7);
        $postRule->push($event);

        $postRule->resolve([
            'rule' => 'ruleIfHoliday',
            'type' => 'public',
            'count' => 1,
            'weekday' => 'monday',
            'direction' => 'next',
            'omit' => [],
        ], 2024);

        $this->assertSame(8, $event->dates[0]->day);
    }

    // =========================================================================
    // getEvent
    // =========================================================================

    /**
     * Return the expected value.
     */
    public function test_getEvent_returns_event(): void
    {
        $holidays = [];
        $postRule = new PostRule('01-01', [], $holidays);
        $event = $this->makeEvent(2024, 1, 1);
        $postRule->push($event);

        $result = $postRule->getEvent(2024);

        $this->assertInstanceOf(CalEvent::class, $result);
    }

    /**
     * Return the expected value.
     */
    public function test_getEvent_no_disable(): void
    {
        $holidays = [];
        $postRule = new PostRule('01-01', ['disable' => []], $holidays);
        $event = $this->makeEvent(2024, 1, 1);
        $postRule->push($event);

        $result = $postRule->getEvent(2024);

        $this->assertSame(1, $result->dates[0]->month ?? null);
        $this->assertSame(1, $result->dates[0]->day ?? null);
    }

    // =========================================================================
    // bridge (private, via resolve)
    // =========================================================================

    /**
     * Rule behavior.
     *
     * Holiday behavior.
     */
    public function test_bridge_resets_event_when_no_neighbors(): void
    {
        $holidays = [];
        $postRule = new PostRule('bridge-rule', [], $holidays);

        // events[0] = events[1] =
        $event0 = $this->makeEvent(2024, 5, 3);
        $event1 = $this->makeEvent(2024, 5, 4);
        $postRule->push($event0);
        $postRule->push($event1);

        $this->invokeExecuteMethod($postRule, 'bridge', [['type' => 'public'], 2024]);

        // found[1] = false -> events[0]
        $this->assertSame([], $event0->dates);
    }

    /**
     * Rule behavior.
     *
     * found = [true] in_array(false, [true]) = false -> reset
     */
    public function test_bridge_no_reset_when_single_event(): void
    {
        $holidays = [];
        $postRule = new PostRule('bridge-rule', [], $holidays);
        $event0 = $this->makeEvent(2024, 5, 3);
        $postRule->push($event0);

        $this->invokeExecuteMethod($postRule, 'bridge', [['type' => 'public'], 2024]);

        $this->assertCount(1, $event0->dates);
    }

    /**
     * Rule behavior.
     */
    public function test_bridge_keeps_event_when_neighbor_found(): void
    {
        $neighborEvent = new CalEvent(['month' => 5, 'day' => 4]);
        $neighborCd = new CalDate(['year' => 2024, 'month' => 5, 'day' => 4]);
        $neighborCd->setOffset(0);
        $neighborEvent->dates[] = $neighborCd;

        // Mocked dependency behavior.
        // Date handling.
        $holidays = [];
        $neighborDateFn = Mockery::mock(DateFn::class);
        $neighborDateFn->ruleStr = 'neighbor-rule';
        $neighborDateFn->event = $neighborEvent;
        $neighborDateFn->shouldReceive('inYear')->with(2024)->andReturnSelf();

        $holidays['neighbor-rule'] = [
            'fn' => $neighborDateFn,
            'type' => 'public',
        ];

        $postRule = new PostRule('bridge-rule', [], $holidays);
        $event0 = $this->makeEvent(2024, 5, 3);
        $event1 = $this->makeEvent(2024, 5, 4);
        $postRule->push($event0);
        $postRule->push($event1);

        $this->invokeExecuteMethod($postRule, 'bridge', [['type' => 'public'], 2024]);

        // found[1] = trueevent1 neighborEvent -> reset
        $this->assertCount(1, $event0->dates);
    }

    // =========================================================================
    // ruleIfHoliday (private, via resolve)
    // =========================================================================

    /**
     * Holiday behavior.
     */
    public function test_ruleIfHoliday_no_matching_holiday(): void
    {
        $holidays = [];
        $postRule = new PostRule('01-01', [], $holidays);
        $event = $this->makeEvent(2024, 1, 1);
        $postRule->push($event);

        $this->invokeExecuteMethod($postRule, 'ruleIfHoliday', [
            ['type' => 'public', 'count' => 1, 'weekday' => 'monday', 'direction' => 'next', 'omit' => []],
            2024,
        ]);

        // Verifies the expected behavior.
        $this->assertSame(1, $event->dates[0]->day);
    }

    /**
     * Holiday behavior.
     *
     * Sunday case.
     */
    public function test_ruleIfHoliday_applies_dateDir_when_match(): void
    {
        $matchEvent = new CalEvent(['month' => 1, 'day' => 7]);
        $matchCd = new CalDate(['year' => 2024, 'month' => 1, 'day' => 7]);
        $matchCd->setOffset(0);
        $matchEvent->dates[] = $matchCd;

        $matchDateFn = Mockery::mock(DateFn::class);
        $matchDateFn->ruleStr = 'other-holiday';
        $matchDateFn->event = $matchEvent;
        $matchDateFn->shouldReceive('inYear')->with(2024)->andReturnSelf();

        $holidays = [
            'other-holiday' => [
                'fn' => $matchDateFn,
                'type' => 'public',
            ],
        ];

        $postRule = new PostRule('01-07', [], $holidays);

        // Date handling.
        $event = $this->makeEvent(2024, 1, 7);
        $postRule->push($event);

        $this->invokeExecuteMethod($postRule, 'ruleIfHoliday', [
            [
                'type' => 'public',
                'count' => 1,
                'weekday' => 'monday',
                'direction' => 'next',
                'omit' => [],
            ],
            2024,
        ]);

        // Sunday case.
        $this->assertSame(8, $event->dates[0]->day);
    }

    // =========================================================================
    // disable (private, via getEvent)
    // =========================================================================

    /**
     * Date handling.
     */
    public function test_disable_exact_date_resets_event(): void
    {
        $holidays = [];
        $opts = ['disable' => ['2024-01-01']];
        $postRule = new PostRule('01-01', $opts, $holidays);
        $event = $this->makeEvent(2024, 1, 1);
        $postRule->push($event);

        $result = $postRule->getEvent(2024);

        $this->assertSame([], $result->dates);
    }

    /**
     * Date handling.
     * Date handling.
     */
    public function test_disable_with_enable_replaces_event(): void
    {
        $holidays = [];
        $opts = [
            'disable' => ['2024-01-01'],
            'enable' => ['2024-01-02'],
        ];
        $postRule = new PostRule('01-01', $opts, $holidays);
        $event = $this->makeEvent(2024, 1, 1);
        $postRule->push($event);

        $result = $postRule->getEvent(2024);

        // Date handling.
        // CalEvent inYear dates[0]
        $this->assertCount(1, $result->dates);
        $this->assertSame(2, $result->dates[0]->day);
    }

    /**
     * Disabled-period handling.
     */
    public function test_disable_by_year_filters_event(): void
    {
        $holidays = [];
        $opts = ['disable' => ['2024']];
        $postRule = new PostRule('01-01', $opts, $holidays);
        $event = $this->makeEvent(2024, 1, 1);
        $postRule->push($event);

        $result = $postRule->getEvent(2024);

        // Return the expected value.
        $this->assertSame([], $result->get(null));
    }

    /**
     * Disabled-period handling.
     */
    public function test_disable_by_year_month_filters_event(): void
    {
        $holidays = [];
        $opts = ['disable' => ['2024-01']];
        $postRule = new PostRule('01-01', $opts, $holidays);
        $event = $this->makeEvent(2024, 1, 1);
        $postRule->push($event);

        $result = $postRule->getEvent(2024);

        $this->assertSame([], $result->get(null));
    }

    /**
     * disable
     */
    public function test_disable_empty_does_nothing(): void
    {
        $holidays = [];
        $opts = ['disable' => []];
        $postRule = new PostRule('01-01', $opts, $holidays);
        $event = $this->makeEvent(2024, 1, 1);
        $postRule->push($event);

        $result = $postRule->getEvent(2024);

        $this->assertCount(1, $result->dates);
    }

    /**
     * Date handling.
     */
    public function test_disable_different_year_does_nothing(): void
    {
        $holidays = [];
        $opts = ['disable' => ['2023-01-01']];
        $postRule = new PostRule('01-01', $opts, $holidays);
        $event = $this->makeEvent(2024, 1, 1);
        $postRule->push($event);

        $result = $postRule->getEvent(2024);

        // Verifies the expected behavior.
        $this->assertCount(1, $result->dates);
    }

    /**
     * Date handling.
     */
    public function test_disable_exact_date_no_match_keeps_event(): void
    {
        $holidays = [];
        $opts = ['disable' => ['2024-01-15']];
        $postRule = new PostRule('01-01', $opts, $holidays);
        // 2024-01-01 disable 2024-01-15
        $event = $this->makeEvent(2024, 1, 1);
        $postRule->push($event);

        $result = $postRule->getEvent(2024);

        // Date handling.
        $this->assertCount(1, $result->dates);
    }

    /**
     * Rule behavior.
     * found[i] = true continue
     */
    public function test_bridge_found_already_true_skips_duplicate(): void
    {
        $neighborEvent = new CalEvent(['month' => 5, 'day' => 4]);
        $neighborCd = new CalDate(['year' => 2024, 'month' => 5, 'day' => 4]);
        $neighborCd->setOffset(0);
        $neighborEvent->dates[] = $neighborCd;

        // Date handling.
        $holidays = [];

        $firstDateFn = Mockery::mock(DateFn::class);
        $firstDateFn->ruleStr = 'first-rule';
        $firstDateFn->event = $neighborEvent;
        $firstDateFn->shouldReceive('inYear')->with(2024)->andReturnSelf();
        $holidays['first-rule'] = ['fn' => $firstDateFn, 'type' => 'public'];

        $secondDateFn = Mockery::mock(DateFn::class);
        $secondDateFn->ruleStr = 'second-rule';
        $secondDateFn->event = $neighborEvent;
        $secondDateFn->shouldReceive('inYear')->with(2024)->andReturnSelf();
        $holidays['second-rule'] = ['fn' => $secondDateFn, 'type' => 'public'];

        $postRule = new PostRule('bridge-rule', [], $holidays);
        $event0 = $this->makeEvent(2024, 5, 3);
        $event1 = $this->makeEvent(2024, 5, 4);
        $postRule->push($event0);
        $postRule->push($event1);

        $this->invokeExecuteMethod($postRule, 'bridge', [['type' => 'public'], 2024]);

        // found[1] holidays true 2 holidays continue
        // event0
        $this->assertCount(1, $event0->dates);
    }

    /**
     * Rule behavior.
     */
    public function test_bridge_skips_already_found_neighbor_while_other_neighbor_is_missing(): void
    {
        $neighborEvent = new CalEvent(['month' => 5, 'day' => 4]);
        $neighborEvent->dates[] = new CalDate(['year' => 2024, 'month' => 5, 'day' => 4]);

        $holidays = [];

        $firstDateFn = Mockery::mock(DateFn::class);
        $firstDateFn->ruleStr = 'first-rule';
        $firstDateFn->event = $neighborEvent;
        $firstDateFn->shouldReceive('inYear')->with(2024)->andReturnSelf();
        $holidays['first-rule'] = ['fn' => $firstDateFn, 'type' => 'public'];

        $secondDateFn = Mockery::mock(DateFn::class);
        $secondDateFn->ruleStr = 'second-rule';
        $secondDateFn->event = $neighborEvent;
        $secondDateFn->shouldReceive('inYear')->with(2024)->andReturnSelf();
        $holidays['second-rule'] = ['fn' => $secondDateFn, 'type' => 'public'];

        $postRule = new PostRule('bridge-rule', [], $holidays);
        $event0 = $this->makeEvent(2024, 5, 3);
        $event1 = $this->makeEvent(2024, 5, 4);
        $event2 = $this->makeEvent(2024, 5, 5);
        $postRule->push($event0);
        $postRule->push($event1);
        $postRule->push($event2);

        $this->invokeExecuteMethod($postRule, 'bridge', [['type' => 'public'], 2024]);

        $this->assertSame([], $event0->dates);
    }
}
