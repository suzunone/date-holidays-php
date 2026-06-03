<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\HolidayRule;

/**
 * HolidayRuleTest tests.
 */
#[CoversClass(HolidayRule::class)]
class HolidayRuleTest extends TestCase
{
    // =========================================================================
    // Verifies the expected behavior.
    // =========================================================================

    /**
     * Verifies the expected behavior.
     */
    public function test_construct_copies_fields(): void
    {
        $rule = new HolidayRule([
            'rule' => '01-01',
            'name' => ['en' => 'New Year'],
            'type' => 'public',
            'substitute' => true,
            'note' => 'テスト',
        ]);

        $this->assertSame('01-01', $rule->rule);
        $this->assertSame(['en' => 'New Year'], $rule->name);
        $this->assertSame('public', $rule->type);
        $this->assertTrue($rule->substitute);
        $this->assertSame('テスト', $rule->note);
    }

    /**
     * fn opts
     */
    public function test_construct_ignores_fn_and_opts(): void
    {
        $rule = new HolidayRule([
            'rule' => '01-01',
            'fn' => 'easter',
            'opts' => ['something' => 'ignored'],
        ]);

        // fn
        $this->assertSame('01-01', $rule->rule);
        // fn/opts $rule->fn
        $this->assertFalse(isset($rule->fn));
        $this->assertFalse(isset($rule->opts));
    }

    /**
     * Verifies the expected behavior.
     */
    public function test_construct_defaults(): void
    {
        $rule = new HolidayRule([]);

        $this->assertSame('', $rule->rule);
        $this->assertSame('', $rule->name);
        $this->assertSame('public', $rule->type);
        $this->assertFalse($rule->substitute);
        $this->assertSame([], $rule->active);
        $this->assertSame([], $rule->disable);
        $this->assertSame([], $rule->enable);
        $this->assertNull($rule->note);
    }

    // =========================================================================
    // disableIn
    // =========================================================================

    /**
     * Add the expected value.
     */
    public function test_disableIn_year_only(): void
    {
        $rule = new HolidayRule(['rule' => '01-01']);
        $rule->disableIn(2024);

        $this->assertContains('2024', $rule->disable);
    }

    /**
     * Add the expected value.
     */
    public function test_disableIn_year_and_month(): void
    {
        $rule = new HolidayRule(['rule' => '01-01']);
        $rule->disableIn(2024, 3);

        $this->assertContains('2024-03', $rule->disable);
    }

    /**
     * Verify the expected behavior.
     */
    public function test_disableIn_month_12(): void
    {
        $rule = new HolidayRule(['rule' => '01-01']);
        $rule->disableIn(2024, 12);

        $this->assertContains('2024-12', $rule->disable);
    }

    /**
     * Sort behavior.
     */
    public function test_disableIn_sorts_disable_array(): void
    {
        $rule = new HolidayRule(['rule' => '01-01']);
        $rule->disableIn(2025);
        $rule->disableIn(2023);
        $rule->disableIn(2024);

        $this->assertSame(['2023', '2024', '2025'], $rule->disable);
    }

    /**
     * Add the expected value.
     */
    public function test_disableIn_year_zero_does_nothing(): void
    {
        $rule = new HolidayRule(['rule' => '01-01']);
        $rule->disableIn(0);

        $this->assertSame([], $rule->disable);
    }

    /**
     * Add the expected value.
     */
    public function test_disableIn_invalid_month_uses_year_only(): void
    {
        $rule = new HolidayRule(['rule' => '01-01']);
        $rule->disableIn(2024, 0);
        $rule->disableIn(2024, 13);

        // Disabled-period handling.
        $this->assertContains('2024', $rule->disable);
        $this->assertNotContains('2024-00', $rule->disable);
        $this->assertNotContains('2024-13', $rule->disable);
    }
}
