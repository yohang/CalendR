<?php

declare(strict_types=1);

namespace CalendR\Test;

use CalendR\Interval;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IntervalTest extends TestCase
{
    #[DataProvider('provideInstants')]
    public function testIsInstant(string $begin, string $end, bool $expected): void
    {
        $this->assertSame($expected, Interval::isInstant(self::date($begin), self::date($end)));
    }

    public static function provideInstants(): iterable
    {
        yield 'ends after its begin' => ['2025-11-02 10:00', '2025-11-02 10:00:01', false];
        yield 'ends at its begin' => ['2025-11-02 10:00', '2025-11-02 10:00', true];
        yield 'ends before its begin' => ['2025-11-02 10:00', '2025-11-02 09:00', true];
    }

    #[DataProvider('provideContains')]
    public function testContains(string $begin, string $end, string $instant, bool $expected): void
    {
        $this->assertSame($expected, Interval::contains(self::date($begin), self::date($end), self::date($instant)));
    }

    public static function provideContains(): iterable
    {
        yield 'before begin' => ['2025-11-02', '2025-11-03', '2025-11-01 23:59:59', false];
        yield 'at begin' => ['2025-11-02', '2025-11-03', '2025-11-02', true];
        yield 'inside' => ['2025-11-02', '2025-11-03', '2025-11-02 12:00', true];
        yield 'just before end' => ['2025-11-02', '2025-11-03', '2025-11-02 23:59:59', true];
        yield 'at end' => ['2025-11-02', '2025-11-03', '2025-11-03', false];
        yield 'after end' => ['2025-11-02', '2025-11-03', '2025-11-04', false];
        yield 'instant, at it' => ['2025-11-02 10:00', '2025-11-02 10:00', '2025-11-02 10:00', true];
        yield 'instant, before it' => ['2025-11-02 10:00', '2025-11-02 10:00', '2025-11-02 09:59:59', false];
        yield 'instant, after it' => ['2025-11-02 10:00', '2025-11-02 10:00', '2025-11-02 10:00:01', false];
        yield 'reversed bounds are an instant at begin' => ['2025-11-02 10:00', '2025-11-02 08:00', '2025-11-02 10:00', true];
        yield 'reversed bounds do not contain what is between' => ['2025-11-02 10:00', '2025-11-02 08:00', '2025-11-02 09:00', false];
    }

    #[DataProvider('provideIncludes')]
    public function testIncludes(string $outerBegin, string $outerEnd, string $innerBegin, string $innerEnd, bool $expected): void
    {
        $this->assertSame(
            $expected,
            Interval::includes(self::date($outerBegin), self::date($outerEnd), self::date($innerBegin), self::date($innerEnd)),
        );
    }

    public static function provideIncludes(): iterable
    {
        yield 'same bounds' => ['2025-11-02', '2025-11-03', '2025-11-02', '2025-11-03', true];
        yield 'strictly inside' => ['2025-11-02', '2025-11-03', '2025-11-02 08:00', '2025-11-02 12:00', true];
        yield 'begins before' => ['2025-11-02', '2025-11-03', '2025-11-01 23:59:59', '2025-11-02 12:00', false];
        yield 'ends after' => ['2025-11-02', '2025-11-03', '2025-11-02 12:00', '2025-11-03 00:00:01', false];
        yield 'around' => ['2025-11-02', '2025-11-03', '2025-11-01', '2025-11-04', false];
        yield 'outside' => ['2025-11-02', '2025-11-03', '2025-11-05', '2025-11-06', false];
        yield 'instant at outer begin' => ['2025-11-02', '2025-11-03', '2025-11-02', '2025-11-02', true];
        yield 'instant inside' => ['2025-11-02', '2025-11-03', '2025-11-02 10:00', '2025-11-02 10:00', true];
        yield 'instant at outer end' => ['2025-11-02', '2025-11-03', '2025-11-03', '2025-11-03', false];
        yield 'instant does not include an interval' => ['2025-11-02', '2025-11-02', '2025-11-02', '2025-11-03', false];
        yield 'instant includes the same instant' => ['2025-11-02', '2025-11-02', '2025-11-02', '2025-11-02', true];
        yield 'instant does not include another instant' => ['2025-11-02', '2025-11-02', '2025-11-03', '2025-11-03', false];
    }

    #[DataProvider('provideOverlaps')]
    public function testOverlaps(string $aBegin, string $aEnd, string $bBegin, string $bEnd, bool $expected): void
    {
        $a = [self::date($aBegin), self::date($aEnd)];
        $b = [self::date($bBegin), self::date($bEnd)];

        $this->assertSame($expected, Interval::overlaps($a[0], $a[1], $b[0], $b[1]));
        $this->assertSame($expected, Interval::overlaps($b[0], $b[1], $a[0], $a[1]), 'Overlapping is symmetric.');
    }

    public static function provideOverlaps(): iterable
    {
        yield 'same bounds' => ['2025-11-02', '2025-11-03', '2025-11-02', '2025-11-03', true];
        yield 'inside' => ['2025-11-02', '2025-11-03', '2025-11-02 08:00', '2025-11-02 12:00', true];
        yield 'around' => ['2025-11-02', '2025-11-03', '2025-11-01', '2025-11-04', true];
        yield 'over the begin' => ['2025-11-02', '2025-11-03', '2025-11-01', '2025-11-02 00:00:01', true];
        yield 'over the end' => ['2025-11-02', '2025-11-03', '2025-11-02 23:59:59', '2025-11-04', true];
        yield 'ends where the other begins' => ['2025-11-02', '2025-11-03', '2025-11-01', '2025-11-02', false];
        yield 'begins where the other ends' => ['2025-11-02', '2025-11-03', '2025-11-03', '2025-11-04', false];
        yield 'apart' => ['2025-11-02', '2025-11-03', '2025-11-05', '2025-11-06', false];
        yield 'instant at begin' => ['2025-11-02', '2025-11-03', '2025-11-02', '2025-11-02', true];
        yield 'instant inside' => ['2025-11-02', '2025-11-03', '2025-11-02 10:00', '2025-11-02 10:00', true];
        yield 'instant at end' => ['2025-11-02', '2025-11-03', '2025-11-03', '2025-11-03', false];
        yield 'instant before' => ['2025-11-02', '2025-11-03', '2025-11-01', '2025-11-01', false];
        yield 'two instants at the same date' => ['2025-11-02', '2025-11-02', '2025-11-02', '2025-11-02', true];
        yield 'two instants at different dates' => ['2025-11-02', '2025-11-02', '2025-11-03', '2025-11-03', false];
    }

    private static function date(string $date): \DateTimeImmutable
    {
        return new \DateTimeImmutable($date, new \DateTimeZone('UTC'));
    }
}
