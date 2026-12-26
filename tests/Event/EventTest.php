<?php

declare(strict_types=1);

namespace CalendR\Test\Event;

use CalendR\Event\Event;
use CalendR\Event\EventInterface;
use CalendR\Event\Exception\InvalidEvent;
use CalendR\Period\Day;
use CalendR\Period\Month;
use CalendR\Period\PeriodInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EventTest extends TestCase
{
    public function testItValidatesInput(): void
    {
        $this->expectException(InvalidEvent::class);
        $this->expectExceptionMessage('Events usually start before they end');

        new Event(new \DateTimeImmutable('now'), new \DateTimeImmutable('-1 day'));
    }

    public function testItCreatesEvent(): void
    {
        $start = new \DateTimeImmutable('2024-01-01 10:00:00');
        $end = new \DateTimeImmutable('2024-01-01 12:00:00');

        $event = new Event($start, $end);

        $this->assertInstanceOf(Event::class, $event);
    }

    #[DataProvider('providePeriods')]
    public function testItContainsPeriod(
        string $begin,
        string $end,
        PeriodInterface $period,
        bool $expected,
    ): void {
        $event = new Event(new \DateTimeImmutable($begin), new \DateTimeImmutable($end));

        $this->assertSame($expected, $event->containsPeriod($period));
    }

    public static function providePeriods(): iterable
    {
        yield ['begin' => '2024-01-01 09:00:00', 'end' => '2024-01-01 11:00:00', 'period' => new Day(new \DateTimeImmutable('2025-11-29 00:00:00')), 'expected' => false];
        yield ['begin' => '2025-11-28 09:00:00', 'end' => '2025-11-30 11:00:00', 'period' => new Day(new \DateTimeImmutable('2025-11-29 00:00:00')), 'expected' => true];
        yield ['begin' => '2025-11-29 00:00:00', 'end' => '2025-11-30 00:00:00', 'period' => new Day(new \DateTimeImmutable('2025-11-29 00:00:00')), 'expected' => true];
    }

    #[DataProvider('provideDates')]
    public function testItContains(
        string $begin,
        string $end,
        \DateTimeImmutable $date,
        bool $expected,
    ): void {
        $event = new Event(new \DateTimeImmutable($begin), new \DateTimeImmutable($end));

        $this->assertSame($expected, $event->contains($date));
    }

    public static function provideDates(): iterable
    {
        yield ['begin' => '2024-01-01 09:00:00', 'end' => '2024-01-01 11:00:00', 'date' => new \DateTimeImmutable('2025-11-29 00:00:00'), 'expected' => false];
        yield ['begin' => '2025-11-28 09:00:00', 'end' => '2025-11-30 11:00:00', 'date' => new \DateTimeImmutable('2025-11-29 00:00:00'), 'expected' => true];
        yield ['begin' => '2025-11-29 00:00:00', 'end' => '2025-11-30 00:00:00', 'date' => new \DateTimeImmutable('2025-11-29 00:00:00'), 'expected' => true];
        yield ['begin' => '2025-11-29 00:00:00', 'end' => '2025-11-30 00:00:00', 'date' => new \DateTimeImmutable('2025-11-30 00:00:00'), 'expected' => false];
        yield 'instant event contains its begin' => ['begin' => '2025-11-29 10:00:00', 'end' => '2025-11-29 10:00:00', 'date' => new \DateTimeImmutable('2025-11-29 10:00:00'), 'expected' => true];
        yield 'instant event, date before' => ['begin' => '2025-11-29 10:00:00', 'end' => '2025-11-29 10:00:00', 'date' => new \DateTimeImmutable('2025-11-29 09:59:59'), 'expected' => false];
        yield 'instant event, date after' => ['begin' => '2025-11-29 10:00:00', 'end' => '2025-11-29 10:00:00', 'date' => new \DateTimeImmutable('2025-11-29 10:00:01'), 'expected' => false];
    }

    #[DataProvider('providerForDuring')]
    public function testIsDuring(EventInterface $event, PeriodInterface $period, bool $result): void
    {
        $this->assertSame($result, $event->isDuring($period));
    }

    public static function providerForDuring(): iterable
    {
        yield [new Event(new \DateTimeImmutable('2025-12-02 08:00'), new \DateTimeImmutable('2025-12-02 12:00')), new Day(new \DateTimeImmutable('2025-12-02')), true];
        yield [new Event(new \DateTimeImmutable('2025-12-03'), new \DateTimeImmutable('2025-12-04')), new Month(new \DateTimeImmutable('2025-12-01')), true];
        yield [new Event(new \DateTimeImmutable('2025-12-03'), new \DateTimeImmutable('2025-12-04')), new Month(new \DateTimeImmutable('2025-11-01')), false];
        yield 'same bounds as period' => [new Event(new \DateTimeImmutable('2025-11-02'), new \DateTimeImmutable('2025-11-03')), new Day(new \DateTimeImmutable('2025-11-02')), true];
        yield [new Event(new \DateTimeImmutable('2025-11-01'), new \DateTimeImmutable('2025-11-03')), new Month(new \DateTimeImmutable('2025-11-01')), true];
        yield 'ends after period end' => [new Event(new \DateTimeImmutable('2025-11-02'), new \DateTimeImmutable('2025-11-03 00:00:01')), new Day(new \DateTimeImmutable('2025-11-02')), false];
        yield 'begins before period begin' => [new Event(new \DateTimeImmutable('2025-11-01 23:59:59'), new \DateTimeImmutable('2025-11-02 12:00')), new Day(new \DateTimeImmutable('2025-11-02')), false];
        yield 'instant at period begin' => [new Event(new \DateTimeImmutable('2025-11-02'), new \DateTimeImmutable('2025-11-02')), new Day(new \DateTimeImmutable('2025-11-02')), true];
        yield 'instant inside period' => [new Event(new \DateTimeImmutable('2025-11-02 10:00'), new \DateTimeImmutable('2025-11-02 10:00')), new Day(new \DateTimeImmutable('2025-11-02')), true];
        yield 'instant at period end' => [new Event(new \DateTimeImmutable('2025-11-03'), new \DateTimeImmutable('2025-11-03')), new Day(new \DateTimeImmutable('2025-11-02')), false];
    }

    #[DataProvider('provideConsistencyCases')]
    public function testContainmentIsConsistent(string $begin, string $end): void
    {
        $event = new Event(new \DateTimeImmutable($begin), new \DateTimeImmutable($end));
        $matchingDays = 0;

        foreach (new Month(new \DateTimeImmutable('2025-11-01')) as $week) {
            foreach ($week as $day) {
                if ($day->containsEvent($event)) {
                    ++$matchingDays;
                }

                if ($event->isDuring($day)) {
                    $this->assertTrue($day->containsEvent($event), 'An event during a period is contained by this period.');
                }

                if ($event->containsPeriod($day)) {
                    $this->assertTrue($day->containsEvent($event), 'An event containing a period is contained by this period.');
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
    }
}
