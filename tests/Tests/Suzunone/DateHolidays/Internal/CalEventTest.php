<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\Internal;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Internal\CalDate;
use Suzunone\DateHolidays\Internal\CalEvent;
use Tests\Suzunone\DateHolidays\InvokeTrait;

/**
 * CalEventTest tests.
 *
 * Verifies the expected behavior.
 * Holiday behavior.
 */
#[CoversClass(CalEvent::class)]
class CalEventTest extends TestCase
{
    use InvokeTrait;

    // =========================================================================
    // Verifies the expected behavior.
    // =========================================================================

    /**
     * Verifies the expected behavior.
     */
    public function test_construct_with_array(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1, 'substitute' => true, 'offset' => 5]);

        $this->assertIsArray($event->opts);
        $this->assertTrue($event->substitute);
        $this->assertSame(5, $event->offset);
        $this->assertSame([], $event->dates);
    }

    /**
     * CalDate opts CalDate
     */
    public function test_construct_with_caldate(): void
    {
        $cd = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $event = new CalEvent($cd);

        $this->assertInstanceOf(CalDate::class, $event->opts);
        // CalDate opts substitute offset
    }

    /**
     * null
     */
    public function test_construct_with_null(): void
    {
        $event = new CalEvent(null);

        $this->assertNull($event->opts);
        $this->assertNull($event->substitute);
        $this->assertNull($event->offset);
    }

    /**
     * active
     */
    public function test_construct_with_active_option(): void
    {
        $active = [['from' => new \DateTimeImmutable('2020-01-01')]];
        $event = new CalEvent(['month' => 1, 'day' => 1, 'active' => $active]);

        $this->assertSame($active, $event->active);
    }

    // =========================================================================
    // inYear
    // =========================================================================

    /**
     * Date handling.
     */
    public function test_inYear_adds_date(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
        $this->assertSame(2024, $event->dates[0]->year);
        $this->assertSame(1, $event->dates[0]->month);
        $this->assertSame(1, $event->dates[0]->day);
    }

    /**
     * Date handling.
     */
    public function test_inYear_accumulates(): void
    {
        $event = new CalEvent(['month' => 12, 'day' => 25]);
        $event->inYear(2024)->inYear(2023);

        $this->assertCount(2, $event->dates);
    }

    /**
     * opts
     */
    public function test_inYear_skips_wrong_year(): void
    {
        // Date handling.
        $event = new CalEvent(['year' => 2022, 'month' => 1, 'day' => 1]);
        $event->inYear(2024);

        $this->assertCount(0, $event->dates);
    }

    /**
     * Date handling.
     */
    public function test_inYear_year_zero_no_filter(): void
    {
        $event = new CalEvent(['year' => 0, 'month' => 1, 'day' => 1]);
        $event->inYear(2024);

        $this->assertCount(1, $event->dates);
    }

    // =========================================================================
    // push
    // =========================================================================

    /**
     * Date handling.
     */
    public function test_push_merges_dates(): void
    {
        $a = new CalEvent(['month' => 1, 'day' => 1]);
        $a->inYear(2024);

        $b = new CalEvent(['month' => 12, 'day' => 25]);
        $b->inYear(2024);

        $a->push($b);

        $this->assertCount(2, $a->dates);
    }

    // =========================================================================
    // reset
    // =========================================================================

    /**
     * Date handling.
     */
    public function test_reset_clears_dates(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);
        $event->inYear(2024);
        $this->assertCount(1, $event->dates);

        $event->reset();

        $this->assertSame([], $event->dates);
    }

    // =========================================================================
    // isEqualDate
    // =========================================================================

    /**
     * Date handling.
     */
    public function test_isEqualDate_match(): void
    {
        $a = new CalEvent(['month' => 1, 'day' => 1]);
        $a->inYear(2024);

        $b = new CalEvent(['month' => 1, 'day' => 1]);
        $b->inYear(2024);

        $this->assertTrue($a->isEqualDate($b));
    }

    /**
     * Date handling.
     */
    public function test_isEqualDate_no_match(): void
    {
        $a = new CalEvent(['month' => 1, 'day' => 1]);
        $a->inYear(2024);

        $b = new CalEvent(['month' => 12, 'day' => 25]);
        $b->inYear(2024);

        $this->assertFalse($a->isEqualDate($b));
    }

    // =========================================================================
    // filterDisabled
    // =========================================================================

    /**
     * Date handling.
     */
    public function test_filterDisabled_by_year(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);
        $event->inYear(2024)->inYear(2023);

        $event->filterDisabled(2024, null);

        $filtered = array_filter($event->dates, fn ($d) => $d->_filter);
        $this->assertCount(1, $filtered);
        $this->assertSame(2024, array_values($filtered)[0]->year);
    }

    /**
     * Date handling.
     */
    public function test_filterDisabled_by_year_and_month(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);
        $event->inYear(2024);

        $event2 = new CalEvent(['month' => 6, 'day' => 15]);
        $event2->inYear(2024);
        $event->push($event2);

        // Disabled-period handling.
        $event->filterDisabled(2024, 1);

        $disabled = array_filter($event->dates, fn ($d) => $d->_filter);
        $this->assertCount(1, $disabled);
        $this->assertSame(1, array_values($disabled)[0]->month);
    }

    /**
     * Filter behavior.
     */
    public function test_filterDisabled_skips_different_month(): void
    {
        $event = new CalEvent(['month' => 6, 'day' => 15]);
        $event->inYear(2024);

        $event->filterDisabled(2024, 1); // 1dates 6

        $disabled = array_filter($event->dates, fn ($d) => $d->_filter);
        $this->assertCount(0, $disabled);
    }

    // =========================================================================
    // filterActive
    // =========================================================================

    /**
     * Date handling.
     */
    public function test_filterActive_with_active_range(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);
        $event->inYear(2024)->inYear(2023);

        $from = new \DateTimeImmutable('2024-01-01', new \DateTimeZone('UTC'));
        $to = new \DateTimeImmutable('2025-01-01', new \DateTimeZone('UTC'));

        $event->filterActive(2024, [['from' => $from, 'to' => $to]]);

        $active = array_filter($event->dates, fn ($d) => !$d->_filter);
        $inactive = array_filter($event->dates, fn ($d) => $d->_filter);
        $this->assertCount(1, $active);
        $this->assertCount(1, $inactive);
    }

    /**
     * Date handling.
     */
    public function test_filterActive_no_active_ranges(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);
        $event->inYear(2024)->inYear(2023);

        $event->filterActive(2024, null);

        $active = array_filter($event->dates, fn ($d) => !$d->_filter);
        $this->assertCount(1, $active);
    }

    /**
     * Date handling.
     */
    public function test_filterActive_skips_already_filtered(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);
        $event->inYear(2024);
        $event->dates[0]->_filter = true; // Filter behavior.

        $from = new \DateTimeImmutable('2024-01-01', new \DateTimeZone('UTC'));
        $event->filterActive(2024, [['from' => $from]]);

        // Filter behavior.
        $this->assertTrue($event->dates[0]->_filter);
    }

    // =========================================================================
    // isActive (protected, via filterActive)
    // =========================================================================

    /**
     * Date handling.
     */
    public function test_filterActive_from_only(): void
    {
        $event = new CalEvent(['month' => 6, 'day' => 1]);
        $event->inYear(2024);

        $from = new \DateTimeImmutable('2023-01-01', new \DateTimeZone('UTC'));
        $event->filterActive(2024, [['from' => $from]]);

        $active = array_filter($event->dates, fn ($d) => !$d->_filter);
        $this->assertCount(1, $active);
    }

    /**
     * Date handling.
     */
    public function test_filterActive_to_only(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);
        $event->inYear(2024);

        $to = new \DateTimeImmutable('2025-01-01', new \DateTimeZone('UTC'));
        $event->filterActive(2024, [['to' => $to]]);

        $active = array_filter($event->dates, fn ($d) => !$d->_filter);
        $this->assertCount(1, $active);
    }

    /**
     * Disabled-period handling.
     */
    public function test_filterActive_no_matching_range(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);
        $event->inYear(2024);

        $from = new \DateTimeImmutable('2025-01-01', new \DateTimeZone('UTC'));
        $to = new \DateTimeImmutable('2026-01-01', new \DateTimeZone('UTC'));
        $event->filterActive(2024, [['from' => $from, 'to' => $to]]);

        $active = array_filter($event->dates, fn ($d) => !$d->_filter);
        $this->assertCount(0, $active);
    }

    /**
     * Disabled-period handling.
     */
    public function test_filterActive_year_mismatch_with_ranges(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);
        $event->inYear(2023);

        $from = new \DateTimeImmutable('2024-01-01', new \DateTimeZone('UTC'));
        $event->filterActive(2024, [['from' => $from]]);

        $active = array_filter($event->dates, fn ($d) => !$d->_filter);
        $this->assertCount(0, $active);
    }

    // =========================================================================
    // setActive
    // =========================================================================

    /**
     * Add the expected value.
     */
    public function test_setActive_adds_entry(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);

        $from = new \DateTimeImmutable('2020-01-01');
        $to = new \DateTimeImmutable('2025-01-01');
        $event->setActive(['from' => $from, 'to' => $to]);

        $this->assertCount(1, $event->active);
        $this->assertSame($from, $event->active[0]['from']);
        $this->assertSame($to, $event->active[0]['to']);
    }

    /**
     * setActive to from to
     */
    public function test_setActive_merges_to_to_last_from_entry(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);

        $from = new \DateTimeImmutable('2020-01-01');
        $to = new \DateTimeImmutable('2025-01-01');

        // Add the expected value.
        $event->setActive(['from' => $from]);
        // to
        $event->setActive(['to' => $to]);

        $this->assertCount(1, $event->active);
        $this->assertSame($from, $event->active[0]['from']);
        $this->assertSame($to, $event->active[0]['to']);
    }

    /**
     * Add the expected value.
     */
    public function test_setActive_to_only_without_from_entry_adds_new(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);

        $to = new \DateTimeImmutable('2025-01-01');
        $event->setActive(['to' => $to]);

        $this->assertCount(1, $event->active);
    }

    // =========================================================================
    // get
    // =========================================================================

    /**
     * Date handling.
     */
    public function test_get_returns_unfiltered_dates(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);
        $event->inYear(2024);

        $result = $event->get(null);

        $this->assertCount(1, $result);
        $this->assertArrayHasKey('date', $result[0]);
        $this->assertArrayHasKey('start', $result[0]);
        $this->assertArrayHasKey('end', $result[0]);
        $this->assertSame('2024-01-01 00:00:00', $result[0]['date']);
    }

    /**
     * Date handling.
     */
    public function test_get_skips_filtered_dates(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);
        $event->inYear(2024);
        $event->dates[0]->_filter = true;

        $result = $event->get(null);

        $this->assertCount(0, $result);
    }

    /**
     * Timezone handling.
     */
    public function test_get_with_timezone(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);
        $event->inYear(2024);

        $result = $event->get('Asia/Tokyo');

        $this->assertInstanceOf(\DateTimeImmutable::class, $result[0]['start']);
        $this->assertSame('Asia/Tokyo', $result[0]['start']->getTimezone()->getName());
    }

    /**
     * substitute true get() substitute
     */
    public function test_get_includes_substitute_flag(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);
        $event->substitute = true;
        $event->inYear(2024);

        $result = $event->get(null);

        $this->assertTrue($result[0]['substitute']);
    }

    /**
     * date substitute true substitute
     */
    public function test_get_includes_date_substitute_flag(): void
    {
        $event = new CalEvent(['month' => 1, 'day' => 1]);
        $event->inYear(2024);
        $event->dates[0]->substitute = true;

        $result = $event->get(null);

        $this->assertTrue($result[0]['substitute']);
    }

    // =========================================================================
    // isEqualDate - _filter skip (lines 119, 124)
    // =========================================================================

    /**
     * Date handling.
     */
    public function test_isEqualDate_skips_filtered_this_dates(): void
    {
        $event1 = new CalEvent(['month' => 1, 'day' => 1]);
        $cd1 = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $cd1->setOffset(0);
        $cd1->_filter = true; // Filter behavior.
        $event1->dates[] = $cd1;

        $event2 = new CalEvent(['month' => 1, 'day' => 1]);
        $cd2 = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $cd2->setOffset(0);
        $event2->dates[] = $cd2;

        // Date handling.
        $this->assertFalse($event1->isEqualDate($event2));
    }

    /**
     * Date handling.
     */
    public function test_isEqualDate_skips_filtered_other_dates(): void
    {
        $event1 = new CalEvent(['month' => 1, 'day' => 1]);
        $cd1 = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $cd1->setOffset(0);
        $event1->dates[] = $cd1;

        $event2 = new CalEvent(['month' => 1, 'day' => 1]);
        $cd2 = new CalDate(['year' => 2024, 'month' => 1, 'day' => 1]);
        $cd2->setOffset(0);
        $cd2->_filter = true; // Filter behavior.
        $event2->dates[] = $cd2;

        // Date handling.
        $this->assertFalse($event1->isEqualDate($event2));
    }
}
