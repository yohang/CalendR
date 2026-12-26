<?php

declare(strict_types=1);

namespace CalendR\Test\Event;

use CalendR\Event\Bounds\CallbackBoundsExtractor;
use CalendR\Event\Event;
use CalendR\Event\EventMatcher;
use CalendR\Event\Exception\InvalidEventBounds;
use CalendR\Period\Day;
use CalendR\Period\Month;
use CalendR\Period\PeriodInterface;
use CalendR\Test\Fixtures\Event\PropertyEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EventMatcherTest extends TestCase
{
    private EventMatcher $matcher;

    protected function setUp(): void
    {
        $this->matcher = new EventMatcher();
    }

    public function testItReadsBounds(): void
    {
        $event = new Event(new \DateTimeImmutable('2025-11-02 08:00'), new \DateTimeImmutable('2025-11-02 12:00'));

        $this->assertEquals(new \DateTimeImmutable('2025-11-02 08:00'), $this->matcher->getBegin($event));
        $this->assertEquals(new \DateTimeImmutable('2025-11-02 12:00'), $this->matcher->getEnd($event));
    }

    public function testTheEndOfAnInstantIsItsBegin(): void
    {
        $event = new Event(new \DateTimeImmutable('2025-11-02 08:00'));

        $this->assertEquals(new \DateTimeImmutable('2025-11-02 08:00'), $this->matcher->getEnd($event));
    }

    public function testItSupportsAttributesByDefault(): void
    {
        $event = new PropertyEvent(new \DateTimeImmutable('2025-11-02 08:00'), new \DateTimeImmutable('2025-11-02 12:00'));

        $this->assertTrue($this->matcher->overlaps($event, new Day(new \DateTimeImmutable('2025-11-02'))));
        $this->assertFalse($this->matcher->overlaps($event, new Day(new \DateTimeImmutable('2025-11-03'))));
    }

    public function testItUsesTheGivenExtractor(): void
    {
        $matcher = new EventMatcher(new CallbackBoundsExtractor(
            static fn (object $event): mixed => $event->from,
            static fn (object $event): mixed => $event->to,
        ));

        $event = new \stdClass();
        $event->from = new \DateTimeImmutable('2025-11-02 08:00');
        $event->to = new \DateTimeImmutable('2025-11-02 12:00');

        $this->assertTrue($matcher->isDuring($event, new Day(new \DateTimeImmutable('2025-11-02'))));
    }

    public function testItRejectsUnsupportedObjects(): void
    {
        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('Unable to read the begin and the end of "stdClass"');

        $this->matcher->overlaps(new \stdClass(), new Day(new \DateTimeImmutable('2025-11-02')));
    }

    #[DataProvider('provideOverlaps')]
    public function testOverlaps(string $month, string $eventBegin, ?string $eventEnd, bool $expected): void
    {
        $period = new Month(new \DateTimeImmutable($month));
        $event = self::event($eventBegin, $eventEnd);

        $this->assertSame($expected, $this->matcher->overlaps($event, $period));
        $this->assertSame($expected, $this->matcher->overlapsRange($event, $period->getBegin(), $period->getEnd()));
    }

    public static function provideOverlaps(): iterable
    {
        yield 'inside' => ['2025-11-01', '2025-11-10', '2025-11-15', true];
        yield 'over period begin' => ['2025-11-01', '2025-10-28', '2025-11-02', true];
        yield 'over period end' => ['2025-11-01', '2025-11-28', '2025-12-03', true];
        yield 'before' => ['2025-11-01', '2025-10-20', '2025-10-25', false];
        yield 'instant at period begin' => ['2025-11-01', '2025-11-01', '2025-11-01', true];
        yield 'instant at period end' => ['2025-11-01', '2025-12-01', '2025-12-01', false];
        yield 'ends at period begin' => ['2025-11-01', '2025-10-28', '2025-11-01', false];
        yield 'ends just after period begin' => ['2025-11-01', '2025-10-28', '2025-11-01 00:00:01', true];
        yield 'begins at period end' => ['2025-11-01', '2025-12-01', '2025-12-03', false];
        yield 'begins just before period end' => ['2025-11-01', '2025-11-30 23:59:59', '2025-12-03', true];
        yield 'same bounds as period' => ['2025-11-01', '2025-11-01', '2025-12-01', true];
        yield 'period is during event' => ['2025-11-01', '2025-10-01', '2026-01-01', true];
        yield 'instant inside period' => ['2025-11-01', '2025-11-15 10:00', '2025-11-15 10:00', true];
        yield 'no end, at period begin' => ['2025-11-01', '2025-11-01', null, true];
        yield 'no end, inside period' => ['2025-11-01', '2025-11-15 10:00', null, true];
        yield 'no end, at period end' => ['2025-11-01', '2025-12-01', null, false];
    }

    #[DataProvider('provideContainsPeriod')]
    public function testContainsPeriod(string $begin, ?string $end, PeriodInterface $period, bool $expected): void
    {
        $this->assertSame($expected, $this->matcher->containsPeriod(self::event($begin, $end), $period));
    }

    public static function provideContainsPeriod(): iterable
    {
        $day = new Day(new \DateTimeImmutable('2025-11-29'));

        yield 'apart' => ['2024-01-01 09:00', '2024-01-01 11:00', $day, false];
        yield 'around' => ['2025-11-28 09:00', '2025-11-30 11:00', $day, true];
        yield 'same bounds' => ['2025-11-29', '2025-11-30', $day, true];
        yield 'begins after period begin' => ['2025-11-29 00:00:01', '2025-11-30', $day, false];
        yield 'ends before period end' => ['2025-11-29', '2025-11-29 23:59:59', $day, false];
        yield 'instant' => ['2025-11-29', null, $day, false];
    }

    #[DataProvider('provideContains')]
    public function testContains(string $begin, ?string $end, string $date, bool $expected): void
    {
        $this->assertSame($expected, $this->matcher->contains(self::event($begin, $end), new \DateTimeImmutable($date)));
    }

    public static function provideContains(): iterable
    {
        yield 'apart' => ['2024-01-01 09:00', '2024-01-01 11:00', '2025-11-29', false];
        yield 'inside' => ['2025-11-28 09:00', '2025-11-30 11:00', '2025-11-29', true];
        yield 'at begin' => ['2025-11-29', '2025-11-30', '2025-11-29', true];
        yield 'at end' => ['2025-11-29', '2025-11-30', '2025-11-30', false];
        yield 'instant event contains its begin' => ['2025-11-29 10:00', '2025-11-29 10:00', '2025-11-29 10:00', true];
        yield 'instant event, date before' => ['2025-11-29 10:00', '2025-11-29 10:00', '2025-11-29 09:59:59', false];
        yield 'instant event, date after' => ['2025-11-29 10:00', '2025-11-29 10:00', '2025-11-29 10:00:01', false];
        yield 'no end, at begin' => ['2025-11-29 10:00', null, '2025-11-29 10:00', true];
        yield 'no end, after begin' => ['2025-11-29 10:00', null, '2025-11-29 10:00:01', false];
    }

    #[DataProvider('provideIsDuring')]
    public function testIsDuring(string $begin, ?string $end, PeriodInterface $period, bool $expected): void
    {
        $this->assertSame($expected, $this->matcher->isDuring(self::event($begin, $end), $period));
    }

    public static function provideIsDuring(): iterable
    {
        $day = new Day(new \DateTimeImmutable('2025-11-02'));

        yield 'inside' => ['2025-11-02 08:00', '2025-11-02 12:00', $day, true];
        yield 'day in its month' => ['2025-12-03', '2025-12-04', new Month(new \DateTimeImmutable('2025-12-01')), true];
        yield 'day in another month' => ['2025-12-03', '2025-12-04', new Month(new \DateTimeImmutable('2025-11-01')), false];
        yield 'same bounds as period' => ['2025-11-02', '2025-11-03', $day, true];
        yield 'begins with the period' => ['2025-11-01', '2025-11-03', new Month(new \DateTimeImmutable('2025-11-01')), true];
        yield 'ends after period end' => ['2025-11-02', '2025-11-03 00:00:01', $day, false];
        yield 'begins before period begin' => ['2025-11-01 23:59:59', '2025-11-02 12:00', $day, false];
        yield 'instant at period begin' => ['2025-11-02', '2025-11-02', $day, true];
        yield 'instant inside period' => ['2025-11-02 10:00', '2025-11-02 10:00', $day, true];
        yield 'instant at period end' => ['2025-11-03', '2025-11-03', $day, false];
        yield 'no end, inside period' => ['2025-11-02 10:00', null, $day, true];
        yield 'no end, at period end' => ['2025-11-03', null, $day, false];
    }

    #[DataProvider('provideConsistencyCases')]
    public function testMatchingIsConsistent(string $begin, ?string $end): void
    {
        $event = self::event($begin, $end);
        $matchingDays = 0;

        foreach (new Month(new \DateTimeImmutable('2025-11-01')) as $week) {
            foreach ($week as $day) {
                if ($this->matcher->overlaps($event, $day)) {
                    ++$matchingDays;
                }

                if ($this->matcher->isDuring($event, $day)) {
                    $this->assertTrue($this->matcher->overlaps($event, $day), 'An event during a period overlaps this period.');
                }

                if ($this->matcher->containsPeriod($event, $day)) {
                    $this->assertTrue($this->matcher->overlaps($event, $day), 'An event containing a period overlaps this period.');
                }
            }
        }

        $this->assertSame(1, $matchingDays);
    }

    public static function provideConsistencyCases(): iterable
    {
        yield 'full day' => ['2025-11-10 00:00', '2025-11-11 00:00'];
        yield 'ends at midnight' => ['2025-11-10 22:00', '2025-11-11 00:00'];
        yield 'begins at midnight' => ['2025-11-10 00:00', '2025-11-10 01:00'];
        yield 'instant at midnight' => ['2025-11-10 00:00', '2025-11-10 00:00'];
        yield 'instant during the day' => ['2025-11-10 10:00', '2025-11-10 10:00'];
        yield 'no end, at midnight' => ['2025-11-10 00:00', null];
    }

    private static function event(string $begin, ?string $end): Event
    {
        return new Event(new \DateTimeImmutable($begin), null === $end ? null : new \DateTimeImmutable($end));
    }
}
