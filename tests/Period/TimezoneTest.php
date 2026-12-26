<?php

declare(strict_types=1);

namespace CalendR\Test\Period;

use CalendR\Calendar;
use CalendR\DayOfWeek;
use CalendR\Period\Day;
use CalendR\Period\Exception\NotADay;
use CalendR\Period\Hour;
use CalendR\Period\Month;
use CalendR\Period\PeriodAbstract;
use CalendR\Period\PeriodFactory;
use CalendR\Period\Range;
use CalendR\Period\Week;
use CalendR\Period\Year;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Periods in several timezones, and around the daylight saving time changes.
 *
 * Where daylight saving time starts at midnight, 00:00 does not exist on that day: the day begins at 01:00.
 * Only past dates are used, their rules will not change.
 */
final class TimezoneTest extends TestCase
{
    private const FORMAT = 'Y-m-d H:i:s.u P';

    /**
     * @return \Iterator<string, array{string, string}>
     */
    public static function provideDaysWithoutMidnight(): \Iterator
    {
        yield 'Brazil' => ['America/Sao_Paulo', '2018-11-04'];
        yield 'Paraguay, the first day of a month' => ['America/Asuncion', '2017-10-01'];
        yield 'Chile' => ['America/Santiago', '2022-09-11'];
        yield 'Cuba' => ['America/Havana', '2022-03-13'];
        yield 'Azores' => ['Atlantic/Azores', '2022-03-27'];
        yield 'Egypt' => ['Africa/Cairo', '2023-04-28'];
    }

    #[DataProvider('provideDaysWithoutMidnight')]
    public function testADayBeginsWithItsFirstInstant(string $timezone, string $date): void
    {
        $begin = self::date($date, $timezone);
        $this->assertSame('01:00:00', $begin->format('H:i:s'), 'Midnight does not exist on this day');

        $day = new Day($begin);
        $previous = new Day(self::date($date.' -1 day', $timezone));
        $next = new Day(self::date($date.' +1 day', $timezone));

        $this->assertSame('00:00:00', $previous->getBegin()->format('H:i:s'));
        $this->assertSame('00:00:00', $next->getBegin()->format('H:i:s'));

        // The days follow each other, in both directions.
        $this->assertSame($begin->format(self::FORMAT), $previous->getEnd()->format(self::FORMAT));
        $this->assertSame($next->getBegin()->format(self::FORMAT), $day->getEnd()->format(self::FORMAT));
        $this->assertTrue($previous->getNext()->equals($day));
        $this->assertTrue($day->getNext()->equals($next));
        $this->assertSame($previous->getBegin()->format(self::FORMAT), $day->getPrevious()->getBegin()->format(self::FORMAT));
        $this->assertSame($begin->format(self::FORMAT), $next->getPrevious()->getBegin()->format(self::FORMAT));

        // It lasts 23 hours.
        $this->assertSame(23 * 3600, $day->getEnd()->getTimestamp() - $day->getBegin()->getTimestamp());
        $this->assertCount(23, iterator_to_array($day, false));
    }

    #[DataProvider('provideDaysWithoutMidnight')]
    public function testOnlyTheFirstInstantOfADayBeginsADay(string $timezone, string $date): void
    {
        $this->assertTrue(Day::isValid(self::date($date, $timezone)));
        $this->assertFalse(Day::isValid(self::date($date.' 02:00', $timezone)));
        $this->assertFalse(Day::isValid(self::date($date.' +1 day 01:00', $timezone)));
        $this->assertFalse(Day::isValid(self::date($date.' -1 day 01:00', $timezone)));

        $this->expectException(NotADay::class);

        new Day(self::date($date.' +1 day 01:00', $timezone));
    }

    public function testADayDoesNotBeginWithMicroseconds(): void
    {
        $this->assertFalse(Day::isValid(new \DateTimeImmutable('2013-05-01 00:00:00.5')));
        $this->assertFalse(Week::isValid(new \DateTimeImmutable('2013-05-06 00:00:00.5')));
        $this->assertFalse(Month::isValid(new \DateTimeImmutable('2013-05-01 00:00:00.5')));
        $this->assertFalse(Year::isValid(new \DateTimeImmutable('2013-01-01 00:00:00.5')));
    }

    public function testMutableDatesAreAccepted(): void
    {
        $this->assertTrue(Day::isValid(new \DateTime('2018-11-04', new \DateTimeZone('America/Sao_Paulo'))));
        $this->assertTrue(Week::isValid(new \DateTime('2018-11-04', new \DateTimeZone('America/Sao_Paulo'))));
        $this->assertFalse(Day::isValid(new \DateTime('2018-11-04 02:00', new \DateTimeZone('America/Sao_Paulo'))));
    }

    #[DataProvider('provideDaysWithoutMidnight')]
    public function testAWeekContainsSevenDays(string $timezone, string $date): void
    {
        $factory = new PeriodFactory();
        $week = $factory->createWeek($factory->findFirstDayOfWeek(self::date($date, $timezone)));

        $days = [];
        foreach ($week as $key => $day) {
            $this->assertSame($day->getBegin()->format('d-m-Y'), $key);
            $days[] = $day->getBegin()->format('Y-m-d');
        }

        $expected = [];
        for ($i = 0; $i < 7; ++$i) {
            $expected[] = $week->getBegin()->modify(\sprintf('+%d days', $i))->format('Y-m-d');
        }

        $this->assertSame($expected, $days);
        $this->assertContains($date, $days);
        $this->assertSame('00:00:00', $week->getEnd()->format('H:i:s'));
    }

    #[DataProvider('provideDaysWithoutMidnight')]
    public function testAWeekCanBeginWithADayWithoutMidnight(string $timezone, string $date): void
    {
        $begin = self::date($date, $timezone);
        $factory = new PeriodFactory(DayOfWeek::from((int) $begin->format('w')));

        $this->assertTrue(Week::isValid($begin));
        $this->assertFalse(Week::isValid($begin->modify('+1 hour')));

        $week = $factory->createWeek($begin);
        $this->assertSame($begin->modify('+7 days')->format('Y-m-d').' 00:00:00', $week->getEnd()->format('Y-m-d H:i:s'));

        $previous = $week->getPrevious();
        $this->assertSame($begin->modify('-7 days')->format('Y-m-d').' 00:00:00', $previous->getBegin()->format('Y-m-d H:i:s'));
        $this->assertTrue($previous->getNext()->equals($week));
        $this->assertTrue($week->getNext()->getPrevious()->equals($week));
    }

    #[DataProvider('provideDaysWithoutMidnight')]
    public function testTheFirstDayOfAWeekIsFoundFromADayWithoutMidnight(string $timezone, string $date): void
    {
        $begin = self::date($date, $timezone);

        // The week begins the day after: its first day is six days before, and begins at midnight.
        $factory = new PeriodFactory(DayOfWeek::from(((int) $begin->format('w') + 1) % 7));
        $this->assertSame(
            $begin->modify('-6 days')->format('Y-m-d').' 00:00:00',
            $factory->findFirstDayOfWeek($begin)->format('Y-m-d H:i:s'),
        );

        // The week begins on that day: it is found from the following days.
        $factory = new PeriodFactory(DayOfWeek::from((int) $begin->format('w')));
        $this->assertSame($begin->format(self::FORMAT), $factory->findFirstDayOfWeek($begin)->format(self::FORMAT));
        $this->assertSame(
            $begin->format(self::FORMAT),
            $factory->findFirstDayOfWeek(self::date($date.' +3 days', $timezone))->format(self::FORMAT),
        );
    }

    public function testTheFirstDayOfAWeekKeepsTheTimeOfADateThatIsNotADayBegin(): void
    {
        $factory = new PeriodFactory();

        $this->assertSame(
            '2022-03-21 15:30:00',
            $factory->findFirstDayOfWeek(self::date('2022-03-24 15:30', 'Atlantic/Azores'))->format('Y-m-d H:i:s'),
        );
        // 01:00 is the begin of the 27th, not of the 30th.
        $this->assertSame(
            '2022-03-28 01:00:00',
            $factory->findFirstDayOfWeek(self::date('2022-03-30 01:00', 'Atlantic/Azores'))->format('Y-m-d H:i:s'),
        );
    }

    #[DataProvider('provideDaysWithoutMidnight')]
    public function testAMonthContainsAllItsDays(string $timezone, string $date): void
    {
        $month = (new Calendar())->getMonth(self::date(substr($date, 0, 7).'-01', $timezone));
        $count = (int) $month->getBegin()->format('t');

        $days = $month->getDays();
        $this->assertCount($count, $days);
        foreach ($days as $index => $day) {
            $this->assertSame($index + 1, (int) $day->getBegin()->format('j'));
            $this->assertTrue(Day::isValid($day->getBegin()));
        }

        $this->assertSame($date, $days[(int) substr($date, 8) - 1]->getBegin()->format('Y-m-d'));
        $this->assertSame('01:00:00', $days[(int) substr($date, 8) - 1]->getBegin()->format('H:i:s'));

        $iterated = [];
        foreach ($month as $week) {
            foreach ($week as $day) {
                if ($month->contains($day->getBegin())) {
                    $iterated[] = $day->getBegin()->format(self::FORMAT);
                }
            }
        }

        $this->assertSame(array_map(static fn (Day $day): string => $day->getBegin()->format(self::FORMAT), $days), $iterated);
    }

    public function testAMonthCanBeginWithADayWithoutMidnight(): void
    {
        $begin = self::date('2017-10-01', 'America/Asuncion');

        $this->assertTrue(Month::isValid($begin));
        $this->assertFalse(Month::isValid($begin->modify('+1 hour')));
        $this->assertFalse(Month::isValid(self::date('2017-10-02', 'America/Asuncion')));

        $october = new Month($begin);
        $september = new Month(self::date('2017-09-01', 'America/Asuncion'));

        $this->assertSame('2017-10-01 01:00:00', $september->getEnd()->format('Y-m-d H:i:s'));
        $this->assertSame('2017-11-01 00:00:00', $october->getEnd()->format('Y-m-d H:i:s'));
        $this->assertTrue($september->getNext()->equals($october));
        $this->assertSame('2017-09-01 00:00:00', $october->getPrevious()->getBegin()->format('Y-m-d H:i:s'));
        $this->assertSame('2017-10-01 01:00:00', $october->getNext()->getPrevious()->getBegin()->format('Y-m-d H:i:s'));
        $this->assertCount(30, $september->getDays());
        $this->assertCount(31, $october->getDays());

        // The last week of September ends with the day without midnight.
        $this->assertSame('2017-10-01 01:00:00', $september->getLastDayOfLastWeek()->format('Y-m-d H:i:s'));
        $extended = $september->getExtendedMonth();
        $this->assertSame('2017-08-28 00:00:00', $extended->getBegin()->format('Y-m-d H:i:s'));
        $this->assertSame('2017-10-02 00:00:00', $extended->getEnd()->format('Y-m-d H:i:s'));

        // The first week of October begins before it.
        $this->assertSame('2017-09-25 00:00:00', $october->getFirstDayOfFirstWeek()->format('Y-m-d H:i:s'));
    }

    /**
     * @return \Iterator<string, array{string, string, DayOfWeek, string, string}>
     */
    public static function provideLastWeeksBeginningWithoutMidnight(): \Iterator
    {
        yield 'Azores, weeks begin on Sunday' => ['Atlantic/Azores', '2022-03-01', DayOfWeek::SUNDAY, '2022-04-02', '2022-04-03'];
        yield 'Egypt, weeks begin on Friday' => ['Africa/Cairo', '2023-04-01', DayOfWeek::FRIDAY, '2023-05-04', '2023-05-05'];
    }

    #[DataProvider('provideLastWeeksBeginningWithoutMidnight')]
    public function testTheLastWeekOfAMonthCanBeginWithADayWithoutMidnight(
        string $timezone,
        string $monthBegin,
        DayOfWeek $firstWeekday,
        string $lastDayOfLastWeek,
        string $extendedEnd,
    ): void {
        $month = new Month(self::date($monthBegin, $timezone), new PeriodFactory($firstWeekday));

        $this->assertSame($lastDayOfLastWeek.' 00:00:00', $month->getLastDayOfLastWeek()->format('Y-m-d H:i:s'));
        $this->assertSame($extendedEnd.' 00:00:00', $month->getExtendedMonth()->getEnd()->format('Y-m-d H:i:s'));

        $weeks = iterator_to_array($month, false);
        $last = $weeks[array_key_last($weeks)];
        $this->assertSame('01:00:00', $last->getBegin()->format('H:i:s'));
        $this->assertSame($extendedEnd.' 00:00:00', $last->getEnd()->format('Y-m-d H:i:s'));
    }

    #[DataProvider('provideDaysWithoutMidnight')]
    public function testAYearContainsAllItsDays(string $timezone, string $date): void
    {
        $year = (new Calendar())->getYear(self::date(substr($date, 0, 4).'-01-01', $timezone));

        $months = 0;
        $days = 0;
        foreach ($year as $number => $month) {
            $this->assertSame(++$months, $number);
            $days += \count($month->getDays());
        }

        $this->assertSame(12, $months);
        $this->assertSame(365, $days);
        $this->assertSame(((int) substr($date, 0, 4) + 1).'-01-01 00:00:00', $year->getEnd()->format('Y-m-d H:i:s'));
    }

    public function testAYearBeginsWithADay(): void
    {
        $this->assertTrue(Year::isValid(self::date('2017-01-01', 'America/Asuncion')));
        $this->assertFalse(Year::isValid(self::date('2017-01-01 01:00', 'America/Asuncion')));
        $this->assertFalse(Year::isValid(self::date('2017-10-01', 'America/Asuncion')));
        $this->assertFalse(Year::isValid(self::date('2017-01-02', 'America/Asuncion')));
    }

    public function testTheHoursOfTheDaysThatChangeTime(): void
    {
        $hours = static fn (string $date): array => array_map(
            static fn (Hour $hour): string => $hour->getBegin()->format('H:i P'),
            iterator_to_array(new Day(self::date($date, 'Europe/Paris')), false),
        );

        $spring = $hours('2025-03-30');
        $this->assertCount(23, $spring);
        $this->assertSame(['01:00 +01:00', '03:00 +02:00'], \array_slice($spring, 1, 2));

        $autumn = $hours('2025-10-26');
        $this->assertCount(25, $autumn);
        $this->assertSame(['02:00 +02:00', '02:00 +01:00', '03:00 +01:00'], \array_slice($autumn, 2, 3));
    }

    public function testPeriodsAreEqualWhenTheyBeginAtTheSameInstant(): void
    {
        $paris = new \DateTimeZone('Europe/Paris');

        // The same local time, an hour apart.
        $this->assertFalse((new Day(self::date('2025-11-10', 'Europe/Paris')))->equals(new Day(self::date('2025-11-10', 'UTC'))));
        // The same instant.
        $this->assertTrue((new Day(self::date('2025-11-10', 'Europe/Paris')))->equals(new Day(self::date('2025-11-10', '+01:00'))));
        $this->assertTrue((new Hour(self::date('2025-11-10 10:00', 'Europe/Paris')))->equals(new Hour(self::date('2025-11-10 09:00', 'UTC'))));

        // The hour that happens twice when the time changes: the same local time, two hours.
        $first = new Hour(self::date('2025-10-26 00:00', 'UTC')->setTimezone($paris));
        $second = new Hour(self::date('2025-10-26 01:00', 'UTC')->setTimezone($paris));
        $this->assertSame($first->format('Y-m-d H:i:s'), $second->format('Y-m-d H:i:s'));
        $this->assertFalse($first->equals($second));
        $this->assertTrue($first->getNext()->equals($second));
        $this->assertTrue($second->getPrevious()->equals($first));
    }

    public function testRangesAreEqualWhenTheyHaveTheSameInstants(): void
    {
        $range = new Range(self::date('2025-11-10 10:00', 'Europe/Paris'), self::date('2025-11-12 10:00', 'Europe/Paris'));

        $this->assertTrue($range->equals(new Range(self::date('2025-11-10 09:00', 'UTC'), self::date('2025-11-12 09:00', 'UTC'))));
        $this->assertTrue($range->equals(new Range(self::date('2025-11-10 10:00', 'Europe/Paris'), self::date('2025-11-12 09:00', 'UTC'))));
        // The same local times in another timezone.
        $this->assertFalse($range->equals(new Range(self::date('2025-11-10 10:00', 'UTC'), self::date('2025-11-12 10:00', 'UTC'))));
        $this->assertFalse($range->equals(new Range(self::date('2025-11-10 09:00', 'UTC'), self::date('2025-11-12 10:00', 'UTC'))));
        $this->assertFalse($range->equals(new Range(self::date('2025-11-10 10:00', 'UTC'), self::date('2025-11-12 09:00', 'UTC'))));
    }

    public function testRangesWithTwoTimezonesFollowEachOther(): void
    {
        // The time changes in Paris between the two bounds.
        $range = new Range(self::date('2022-03-26 12:00', 'Europe/Paris'), self::date('2022-03-27 12:00', 'UTC'));

        $next = $range->getNext();
        $this->assertSame('2022-03-27 12:00:00 +00:00', $next->getBegin()->format('Y-m-d H:i:s P'));
        $this->assertSame('2022-03-28 13:00:00 +00:00', $next->getEnd()->format('Y-m-d H:i:s P'));

        $previous = $range->getPrevious();
        $this->assertSame('2022-03-25 11:00:00 +01:00', $previous->getBegin()->format('Y-m-d H:i:s P'));
        $this->assertSame('2022-03-26 12:00:00 +01:00', $previous->getEnd()->format('Y-m-d H:i:s P'));
    }

    public function testACustomPeriodCanAlignItsBounds(): void
    {
        // A period of 90 minutes whose bounds are moved to the hour they are in.
        $period = new class(new \DateTimeImmutable('2025-11-10 10:00')) extends PeriodAbstract {
            #[\Override]
            public function getDatePeriod(): \DatePeriod
            {
                return new \DatePeriod($this->begin, new \DateInterval('PT1M'), $this->end);
            }

            #[\Override]
            public static function isValid(\DateTimeInterface $start): bool
            {
                return true;
            }

            #[\Override]
            public static function getDateInterval(): \DateInterval
            {
                return new \DateInterval('PT90M');
            }

            #[\Override]
            protected static function align(\DateTimeImmutable $date): \DateTimeImmutable
            {
                $date = parent::align($date);

                return $date->setTime((int) $date->format('G'), 0);
            }
        };

        $this->assertSame('2025-11-10 11:00:00', $period->getEnd()->format('Y-m-d H:i:s'));
        $this->assertSame('2025-11-10 08:00:00', $period->getPrevious()->getBegin()->format('Y-m-d H:i:s'));
    }

    private static function date(string $date, string $timezone): \DateTimeImmutable
    {
        return new \DateTimeImmutable($date, new \DateTimeZone($timezone));
    }
}
