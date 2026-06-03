<?php

declare(strict_types=1);

namespace Tests\Suzunone\DateHolidays\Internal;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Suzunone\DateHolidays\Internal\CalEvent;
use Suzunone\DateHolidays\Internal\CalEventFactory;
use Suzunone\DateHolidays\CalEvents\BengaliRevisedCalEvent;
use Suzunone\DateHolidays\CalEvents\ChineseCalEvent;
use Suzunone\DateHolidays\CalEvents\EasterCalEvent;
use Suzunone\DateHolidays\CalEvents\EquinoxCalEvent;
use Suzunone\DateHolidays\CalEvents\HebrewCalEvent;
use Suzunone\DateHolidays\CalEvents\HijriCalEvent;
use Suzunone\DateHolidays\CalEvents\JalaaliCalEvent;
use Suzunone\DateHolidays\CalEvents\JulianCalEvent;

/**
 * CalEventFactoryTest tests.
 *
 * opts['fn'] CalEvent
 */
#[CoversClass(CalEventFactory::class)]
class CalEventFactoryTest extends TestCase
{
    /**
     * fn
     *
     * @return array<string, array{string, class-string}>
     */
    public static function provideFnToClass(): array
    {
        return [
            'gregorian → CalEvent' => ['gregorian',       CalEvent::class],
            'easter → EasterCalEvent' => ['easter',          EasterCalEvent::class],
            'orthodox → EasterCalEvent' => ['orthodox',        EasterCalEvent::class],
            'julian → JulianCalEvent' => ['julian',          JulianCalEvent::class],
            'islamic → HijriCalEvent' => ['islamic',         HijriCalEvent::class],
            'hebrew → HebrewCalEvent' => ['hebrew',          HebrewCalEvent::class],
            'jalaali → JalaaliCalEvent' => ['jalaali',         JalaaliCalEvent::class],
            'chinese → ChineseCalEvent' => ['chinese',         ChineseCalEvent::class],
            'korean → ChineseCalEvent' => ['korean',          ChineseCalEvent::class],
            'vietnamese → ChineseCalEvent' => ['vietnamese',      ChineseCalEvent::class],
            'equinox → EquinoxCalEvent' => ['equinox',         EquinoxCalEvent::class],
            'bengali-revised → BengaliRevised' => ['bengali-revised', BengaliRevisedCalEvent::class],
            'unknown → CalEvent' => ['unknown_fn',      CalEvent::class],
        ];
    }

    /**
     * fn
     *
     * @param string $fn Value.
     * @param class-string $expectedClass Value.
     */
    #[DataProvider('provideFnToClass')]
    public function test_create_returns_correct_class(string $fn, string $expectedClass): void
    {
        $event = CalEventFactory::create(['fn' => $fn, 'month' => 1, 'day' => 1]);

        $this->assertInstanceOf($expectedClass, $event);
    }

    /**
     * fn CalEvent : gregorian
     */
    public function test_create_without_fn_returns_calevent(): void
    {
        $event = CalEventFactory::create(['month' => 1, 'day' => 1]);

        $this->assertInstanceOf(CalEvent::class, $event);
        // Verify the expected behavior.
        $this->assertSame(CalEvent::class, $event::class);
    }
}
