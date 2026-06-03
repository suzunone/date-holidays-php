<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\Internal;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Internal\CalEvent;
use Suzunone\DateHolidays\Internal\DateFn;
use Tests\Suzunone\DateHolidays\InvokeTrait;

/**
 * DateFnTest tests.
 *
 * Verifies the expected behavior.
 * Rule behavior.
 */
#[CoversClass(DateFn::class)]
class DateFnTest extends TestCase
{
    use InvokeTrait;

    // =========================================================================
    // Verifies the expected behavior.
    // =========================================================================

    /**
     * Rule behavior.
     */
    public function test_constructor_valid_rule_sets_ok_true(): void
    {
        $holidays = [];
        $dateFn = new DateFn('01-01', $holidays);

        $this->assertTrue($dateFn->ok);
    }

    /**
     * Rule behavior.
     */
    public function test_constructor_invalid_rule_sets_ok_false(): void
    {
        $holidays = [];
        $dateFn = new DateFn('INVALID###RULE', $holidays);

        $this->assertFalse($dateFn->ok);
    }

    /**
     * ruleStr
     */
    public function test_constructor_sets_ruleStr(): void
    {
        $holidays = [];
        $dateFn = new DateFn('01-01', $holidays);

        $this->assertSame('01-01', $dateFn->ruleStr);
    }

    /**
     * event null
     */
    public function test_constructor_event_is_null(): void
    {
        $holidays = [];
        $dateFn = new DateFn('01-01', $holidays);

        $this->assertNull($dateFn->event);
    }

    /**
     * Rule behavior.
     */
    public function test_constructor_sets_opts_from_holidays(): void
    {
        $holidays = [
            '01-01' => ['name' => 'New Year', 'type' => 'public'],
        ];
        $dateFn = new DateFn('01-01', $holidays);

        $opts = $this->invokeGetProperty($dateFn, 'opts');
        $this->assertSame('New Year', $opts['name']);
    }

    // =========================================================================
    // inYear
    // =========================================================================

    /**
     * inYear fluent
     */
    public function test_inYear_returns_self(): void
    {
        $holidays = [];
        $dateFn = new DateFn('01-01', $holidays);

        $result = $dateFn->inYear(2024);

        $this->assertSame($dateFn, $result);
    }

    /**
     * inYear event CalEvent
     */
    public function test_inYear_sets_event(): void
    {
        $holidays = [];
        $dateFn = new DateFn('01-01', $holidays);

        $dateFn->inYear(2024);

        $this->assertInstanceOf(CalEvent::class, $dateFn->event);
    }

    /**
     * inYear 2
     *
     * 1 2 CalEvent
     */
    public function test_inYear_caches_result(): void
    {
        $holidays = [];
        $dateFn = new DateFn('01-01', $holidays);

        $dateFn->inYear(2024);
        $event1 = $dateFn->event;

        $dateFn->inYear(2024);
        $event2 = $dateFn->event;

        $this->assertSame($event1, $event2);
    }

    /**
     * inYear
     */
    public function test_inYear_caches_per_year(): void
    {
        $holidays = [];
        $dateFn = new DateFn('01-01', $holidays);

        $dateFn->inYear(2024);
        $event2024 = $dateFn->event;

        $dateFn->inYear(2023);
        $event2023 = $dateFn->event;

        $this->assertNotSame($event2024, $event2023);
    }

    /**
     * Calculate the expected value.
     */
    public function test_inYear_stores_in_cache(): void
    {
        $holidays = [];
        $dateFn = new DateFn('01-01', $holidays);

        $dateFn->inYear(2024);

        $cache = $this->invokeGetProperty($dateFn, 'cache');
        $this->assertArrayHasKey(2024, $cache);
    }

    // =========================================================================
    // get
    // =========================================================================

    /**
     * Return the expected value.
     */
    public function test_get_returns_empty_when_no_event(): void
    {
        $holidays = [];
        $dateFn = new DateFn('01-01', $holidays);

        $result = $dateFn->get(null);

        $this->assertSame([], $result);
    }

    /**
     * Holiday behavior.
     */
    public function test_get_returns_holidays_after_inYear(): void
    {
        $holidays = [];
        $dateFn = new DateFn('01-01', $holidays);

        $dateFn->inYear(2024);
        $result = $dateFn->get(null);

        $this->assertIsArray($result);
        $this->assertNotEmpty($result);
        $this->assertArrayHasKey('date', $result[0]);
        $this->assertArrayHasKey('start', $result[0]);
        $this->assertArrayHasKey('end', $result[0]);
    }

    /**
     * Timezone handling.
     */
    public function test_get_with_timezone(): void
    {
        $holidays = [];
        $dateFn = new DateFn('01-01', $holidays);

        $dateFn->inYear(2024);
        $result = $dateFn->get('Asia/Tokyo');

        $this->assertSame('Asia/Tokyo', $result[0]['start']->getTimezone()->getName());
    }

    /**
     * Rule behavior.
     */
    public function test_get_returns_correct_date_string(): void
    {
        $holidays = [];
        $dateFn = new DateFn('01-01', $holidays);

        $dateFn->inYear(2024);
        $result = $dateFn->get(null);

        $this->assertSame('2024-01-01 00:00:00', $result[0]['date']);
    }

    // =========================================================================
    // inYear - else branch (lines 83-84): CalEvent token + modifier token
    // =========================================================================

    /**
     * Rule behavior.
     * else ruleFn->resolve + postProc->resolve
     *
     * Date handling.
     */
    public function test_inYear_else_branch_with_dateIfThen_rule(): void
    {
        $holidays = [];
        $dateFn = new DateFn('01-01 if sunday then next monday', $holidays);

        $this->assertTrue($dateFn->ok);

        $dateFn->inYear(2023); // Sunday case.

        $this->assertNotNull($dateFn->event);
        $result = $dateFn->get(null);
        // Monday case.
        $this->assertSame('2023-01-02 00:00:00', $result[0]['date']);
    }

    /**
     * Rule behavior.
     *
     * Holiday behavior.
     */
    public function test_inYear_resolves_ruleIfHoliday_post_rule(): void
    {
        $holidays = [];
        $dateFn = new DateFn('05-01 if is holiday then next day', $holidays);

        $holidays['05-01'] = ['fn' => new DateFn('05-01', $holidays), 'type' => 'public'];

        $this->assertTrue($dateFn->ok);

        $dateFn->inYear(2024);
        $result = $dateFn->get(null);

        $this->assertSame('2024-05-02 00:00:00', $result[0]['date']);
    }
}
