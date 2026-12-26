<?php

declare(strict_types=1);

namespace CalendR\Test\Period;

use CalendR\Period\Day;
use CalendR\Period\Exception\NotAMinute;
use CalendR\Period\Hour;
use CalendR\Period\Minute;
use CalendR\Period\PeriodFactory;
use CalendR\Period\PeriodFactoryInterface;
use CalendR\Period\PeriodInterface;
use CalendR\Period\Second;
use CalendR\Period\Year;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;

final class MinuteTest extends TestCase
{
    use ProphecyTrait;

    public static function providerConstructInvalid(): \Iterator
    {
        yield [new \DateTimeImmutable('2014-12-10 17:30:34')];
        yield [new \DateTimeImmutable('2014-12-10 00:00:01')];
        yield [new \DateTimeImmutable('2014-12-10 17:30:00.000001')];
        yield [new \DateTime('2014-12-10 17:30:34')];
        yield [new \DateTime('2014-12-10 00:00:01')];
        yield [new \DateTime('2014-12-10 17:30:00.000001')];
    }

    public static function providerConstructValid(): \Iterator
    {
        yield [new \DateTimeImmutable('2012-01-03')];
        yield [new \DateTimeImmutable('2011-12-10 17:45')];
        yield [new \DateTimeImmutable('2013-07-13 00:00:00')];
        yield [new \DateTime('2012-01-03')];
        yield [new \DateTime('2011-12-10 17:45')];
        yield [new \DateTime('2013-07-13 00:00:00')];
    }

    #[DataProvider('providerConstructInvalid')]
    public function testConstructInvalid(\DateTimeInterface $start): void
    {
        $this->expectException(NotAMinute::class);

        new Minute($start, $this->prophesize(PeriodFactoryInterface::class)->reveal());
    }

    #[DataProvider('providerConstructValid')]
    public function testConstructValid(\DateTimeInterface $start): void
    {
        $minute = new Minute($start, $this->prophesize(PeriodFactoryInterface::class)->reveal());

        $this->assertInstanceOf(Minute::class, $minute);
    }

    public static function providerContains(): \Iterator
    {
        yield [
            new \DateTimeImmutable('2012-01-02'),
            new \DateTimeImmutable('2012-01-02'),
            new \DateTimeImmutable('2012-01-03'),
        ];
        yield [
            new \DateTimeImmutable('2012-01-02'),
            new \DateTimeImmutable('2012-01-02 00:00:34'),
            new \DateTimeImmutable('2012-01-02 00:01:00'),
        ];
        yield [
            new \DateTimeImmutable('2012-05-30 05:23'),
            new \DateTimeImmutable('2012-05-30 05:23:23'),
            new \DateTimeImmutable('2012-05-30'),
        ];
        yield [
            new \DateTime('2012-01-02'),
            new \DateTime('2012-01-02'),
            new \DateTime('2012-01-03'),
        ];
        yield [
            new \DateTime('2012-01-02'),
            new \DateTime('2012-01-02 00:00:34'),
            new \DateTime('2012-01-02 00:01:00'),
        ];
        yield [
            new \DateTime('2012-05-30 05:23'),
            new \DateTime('2012-05-30 05:23:23'),
            new \DateTime('2012-05-30'),
        ];
    }

    #[DataProvider('providerContains')]
    public function testContains(\DateTimeInterface $start, \DateTimeInterface $contain, \DateTimeInterface $notContain): void
    {
        $minute = new Minute($start, $this->prophesize(PeriodFactoryInterface::class)->reveal());

        $this->assertTrue($minute->contains($contain));
        $this->assertFalse($minute->contains($notContain));
    }

    public function testGetNext(): void
    {
        $minute = new Minute(new \DateTimeImmutable('2012-01-01 05:00'), $this->prophesize(PeriodFactoryInterface::class)->reveal());
        $this->assertSame('2012-01-01 05:01', $minute->getNext()->getBegin()->format('Y-m-d H:i'));

        $minute = new Minute(new \DateTimeImmutable('2012-01-31 14:59'), $this->prophesize(PeriodFactoryInterface::class)->reveal());
        $this->assertSame('2012-01-31 15:00', $minute->getNext()->getBegin()->format('Y-m-d H:i'));

        $minute = new Minute(new \DateTimeImmutable('2013-02-28 23:59'), $this->prophesize(PeriodFactoryInterface::class)->reveal());
        $this->assertSame('2013-03-01 00:00', $minute->getNext()->getBegin()->format('Y-m-d H:i'));
    }

    public function testGetPrevious(): void
    {
        $minute = new Minute(new \DateTimeImmutable('2012-01-01 00:00'), $this->prophesize(PeriodFactoryInterface::class)->reveal());
        $this->assertSame('2011-12-31 23:59', $minute->getPrevious()->getBegin()->format('Y-m-d H:i'));

        $minute = new Minute(new \DateTimeImmutable('2012-01-31 05:00'), $this->prophesize(PeriodFactoryInterface::class)->reveal());
        $this->assertSame('2012-01-31 04:59', $minute->getPrevious()->getBegin()->format('Y-m-d H:i'));

        $minute = new Minute(new \DateTimeImmutable('2012-01-31 05:25'), $this->prophesize(PeriodFactoryInterface::class)->reveal());
        $this->assertSame('2012-01-31 05:24', $minute->getPrevious()->getBegin()->format('Y-m-d H:i'));
    }

    public function testGetDatePeriod(): void
    {
        $minute = new Minute(new \DateTimeImmutable('2012-01-31 13:12'), $this->prophesize(PeriodFactoryInterface::class)->reveal());
        $i = 0;
        foreach ($minute->getDatePeriod() as $DateTimeImmutable) {
            ++$i;
            $this->assertSame('2012-01-31 13:12', $DateTimeImmutable->format('Y-m-d H:i'));
        }

        $this->assertSame(60, $i);
    }

    public function testCurrentMinute(): void
    {
        $currentDateTimeImmutable = new \DateTimeImmutable();
        $otherDateTimeImmutable = (clone $currentDateTimeImmutable)->add(new \DateInterval('PT5M'));

        $currentMinute = new Minute(new \DateTimeImmutable(date('Y-m-d H:i')), $this->prophesize(PeriodFactoryInterface::class)->reveal());
        $otherMinute = $currentMinute->getNext();

        $this->assertTrue($currentMinute->contains($currentDateTimeImmutable));
        $this->assertFalse($currentMinute->contains($otherDateTimeImmutable));
        $this->assertFalse($otherMinute->contains($currentDateTimeImmutable));
    }

    public function testToString(): void
    {
        $minute = new Minute(new \DateTimeImmutable(date('Y-m-d H:i')), $this->prophesize(PeriodFactoryInterface::class)->reveal());
        $this->assertSame($minute->getBegin()->format('i'), (string) $minute);
    }

    public function testIsValid(): void
    {
        $this->assertTrue(Minute::isValid(new \DateTimeImmutable('2014-03-05')));
        $this->assertTrue(Minute::isValid(new \DateTimeImmutable('2014-03-05 18:00')));
        $this->assertTrue(Minute::isValid(new \DateTimeImmutable('2014-03-05 18:36')));
        $this->assertFalse(Minute::isValid(new \DateTimeImmutable('2014-03-05 18:36:15')));
        $this->assertTrue(Minute::isValid(new \DateTime('2014-03-05')));
        $this->assertTrue(Minute::isValid(new \DateTime('2014-03-05 18:00')));
        $this->assertTrue(Minute::isValid(new \DateTime('2014-03-05 18:36')));
        $this->assertFalse(Minute::isValid(new \DateTime('2014-03-05 18:36:15')));
    }

    #[DataProvider('providerIncludes')]
    public function testIncludes(\DateTimeInterface $begin, PeriodInterface $period, bool $strict, bool $result): void
    {
        $minute = new Minute($begin, $this->prophesize(PeriodFactoryInterface::class)->reveal());
        $this->assertSame($result, $minute->includes($period, $strict));
    }

    public function testFormat(): void
    {
        $minute = new Minute(new \DateTimeImmutable(date('Y-m-d H:00')), $this->prophesize(PeriodFactoryInterface::class)->reveal());
        $this->assertSame(date('Y-m-d H:00'), $minute->format('Y-m-d H:i'));

        $minute = new Minute(new \DateTime(date('Y-m-d H:00')), $this->prophesize(PeriodFactoryInterface::class)->reveal());
        $this->assertSame(date('Y-m-d H:00'), $minute->format('Y-m-d H:i'));
    }

    public function testIsCurrent(): void
    {
        $currentMinute = new Minute(new \DateTimeImmutable(date('Y-m-d H:i')), $this->prophesize(PeriodFactoryInterface::class)->reveal());
        $otherMinute = new Minute(new \DateTimeImmutable('1988-11-12 16:00'), $this->prophesize(PeriodFactoryInterface::class)->reveal());

        $this->assertTrue($currentMinute->isCurrent());
        $this->assertFalse($otherMinute->isCurrent());

        $currentMinute = new Minute(new \DateTime(date('Y-m-d H:i')), $this->prophesize(PeriodFactoryInterface::class)->reveal());
        $otherMinute = new Minute(new \DateTime('1988-11-12 16:00'), $this->prophesize(PeriodFactoryInterface::class)->reveal());

        $this->assertTrue($currentMinute->isCurrent());
        $this->assertFalse($otherMinute->isCurrent());
    }

    public static function providerIncludes(): \Iterator
    {
        yield [new \DateTimeImmutable('2013-09-01 12:00'), new Year(new \DateTimeImmutable('2013-01-01')), true, false];
        yield [new \DateTimeImmutable('2013-09-01 12:00'), new Year(new \DateTimeImmutable('2013-01-01')), false, true];
        yield [new \DateTimeImmutable('2013-09-01 12:00'), new Year(new \DateTimeImmutable('2013-01-01')), false, true];
        yield [new \DateTimeImmutable('2013-09-01 12:00'), new Day(new \DateTimeImmutable('2013-09-01')), true, false];
        yield [new \DateTimeImmutable('2013-09-01 12:00'), new Day(new \DateTimeImmutable('2013-09-01')), false, true];
        yield [new \DateTimeImmutable('2013-09-01 12:00'), new Hour(new \DateTimeImmutable('2013-09-01 12:00')), true, false];
        yield [new \DateTimeImmutable('2013-09-01 12:00'), new Hour(new \DateTimeImmutable('2013-09-01 12:00')), false, true];
        yield [new \DateTimeImmutable('2013-09-01 12:00'), new Minute(new \DateTimeImmutable('2013-09-01 12:00')), true, true];
        yield [new \DateTimeImmutable('2013-09-01 12:00'), new Minute(new \DateTimeImmutable('2013-09-01 12:34')), false, false];
        yield [new \DateTimeImmutable('2013-09-01 12:00'), new Second(new \DateTimeImmutable('2013-09-01 12:00:00')), true, true];
        yield [new \DateTimeImmutable('2013-09-01 12:00'), new Second(new \DateTimeImmutable('2013-09-01 12:00:00')), false, true];
        yield [new \DateTimeImmutable('2013-09-01 12:00'), new Second(new \DateTimeImmutable('2013-09-01 12:00:30')), true, true];
        yield [new \DateTimeImmutable('2013-09-01 12:00'), new Second(new \DateTimeImmutable('2013-09-01 12:00:30')), false, true];
        yield [new \DateTime('2013-09-01 12:00'), new Year(new \DateTime('2013-01-01')), true, false];
        yield [new \DateTime('2013-09-01 12:00'), new Year(new \DateTime('2013-01-01')), false, true];
        yield [new \DateTime('2013-09-01 12:00'), new Year(new \DateTime('2013-01-01')), false, true];
        yield [new \DateTime('2013-09-01 12:00'), new Day(new \DateTime('2013-09-01')), true, false];
        yield [new \DateTime('2013-09-01 12:00'), new Day(new \DateTime('2013-09-01')), false, true];
        yield [new \DateTime('2013-09-01 12:00'), new Hour(new \DateTime('2013-09-01 12:00')), true, false];
        yield [new \DateTime('2013-09-01 12:00'), new Hour(new \DateTime('2013-09-01 12:00')), false, true];
        yield [new \DateTime('2013-09-01 12:00'), new Minute(new \DateTime('2013-09-01 12:00')), true, true];
        yield [new \DateTime('2013-09-01 12:00'), new Minute(new \DateTime('2013-09-01 12:34')), false, false];
        yield [new \DateTime('2013-09-01 12:00'), new Second(new \DateTime('2013-09-01 12:00:00')), true, true];
        yield [new \DateTime('2013-09-01 12:00'), new Second(new \DateTime('2013-09-01 12:00:00')), false, true];
        yield [new \DateTime('2013-09-01 12:00'), new Second(new \DateTime('2013-09-01 12:00:30')), true, true];
        yield [new \DateTime('2013-09-01 12:00'), new Second(new \DateTime('2013-09-01 12:00:30')), false, true];
    }

    public function testIteration(): void
    {
        $start = new \DateTimeImmutable('2012-01-15 15:47');
        $minute = new Minute($start, new PeriodFactory());

        $i = 0;
        foreach ($minute as $secondKey => $second) {
            $this->assertIsInt($secondKey);
            $this->assertSame((int) $second->getBegin()->format('s'), $secondKey);
            $this->assertInstanceOf(Second::class, $second);
            $this->assertSame($start->format('Y-m-d H:i:s'), $second->getBegin()->format('Y-m-d H:i:s'));

            $start = $start->add(new \DateInterval('PT1S'));
            ++$i;
        }

        $this->assertSame(60, $i);
    }
}
