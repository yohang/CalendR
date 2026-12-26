<?php

declare(strict_types=1);

namespace CalendR\Test\Event\Collection;

use CalendR\Event\Bounds\CallbackBoundsExtractor;
use CalendR\Event\Collection\IndexedCollection;
use CalendR\Event\Event;
use CalendR\Event\EventMatcher;
use CalendR\Period\Day;
use CalendR\Test\Fixtures\Event\PropertyEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;

final class IndexedCollectionTest extends TestCase
{
    use ProphecyTrait;

    private static array $events = [];
    private IndexedCollection $collection;

    protected function setUp(): void
    {
        $this->collection = new IndexedCollection(self::$events);
    }

    public static function setUpBeforeClass(): void
    {
        self::$events = [
            new Event(new \DateTime('2012-05-09T10:00:00'), new \DateTime('2012-05-09T17:00:00')),
            new Event(new \DateTime('2012-05-10T10:00:00'), new \DateTime('2012-05-10T17:00:00')),
            new Event(new \DateTime('2012-05-11T10:00:00'), new \DateTime('2012-05-11T17:00:00')),
            new Event(new \DateTime('2012-05-12T10:00:00'), new \DateTime('2012-05-12T17:00:00')),
            new Event(new \DateTime('2012-05-13T10:00:00'), new \DateTime('2012-05-13T17:00:00')),
        ];
    }

    public function testConstruct(): void
    {
        $this->assertCount(5, $this->collection);
    }

    public function getAddData(): array
    {
        return [
            [new Event(new \DateTime('2012-05-03T10:00:00'), new \DateTime('2012-05-03T18:00:00')), 6],
            [new Event(new \DateTime('2012-05-03T13:00:00'), new \DateTime('2012-05-03T16:00:00')), 7],
            [new Event(new \DateTime('2012-05-05T13:00:00'), new \DateTime('2012-05-05T16:00:00')), 8],
        ];
    }

    public function testAdd(): void
    {
        foreach ($this->getAddData() as $data) {
            $this->collection->add($data[0]);
            $this->assertCount($data[1], $this->collection);
        }
    }

    public function testRemove(): void
    {
        // Remove an event
        $this->collection->remove(self::$events[2]);
        $this->assertCount(4, $this->collection);

        // Remove the same event, nothing should happen
        $this->collection->remove(self::$events[2]);
        $this->assertCount(4, $this->collection);

        // Remove an other event
        $this->collection->remove(self::$events[4]);
        $this->assertCount(3, $this->collection);
    }

    public static function findProvider(): \Iterator
    {
        yield ['2012-05-09', 1, 0];
        yield [new \DateTime('2012-05-09T05:56:00'), 1, 0];
        yield [new Day(new \DateTime('2012-05-09')), 1, 0];
        yield [new Day(new \DateTime('2011-05-09')), 0, null];
    }

    #[DataProvider('findProvider')]
    public function testFind(string|\DateTime|Day $index, int $count, ?int $eventIndex): void
    {
        $events = $this->collection->find($index);
        $this->assertCount($count, $events);
        if ($count > 0) {
            $this->assertSame(self::$events[$eventIndex], $events[0]);
        }
    }

    #[DataProvider('findProvider')]
    public function testHas(string|\DateTime|Day $index, int $count): void
    {
        $this->assertSame($count > 0, $this->collection->has($index));
    }

    public function testAll(): void
    {
        $this->assertCount(\count($this->collection), $this->collection->all());

        foreach ($this->collection->all() as $index => $event) {
            $this->assertSame(self::$events[$index], $event);
        }
    }

    public function testIterationIsIndexed(): void
    {
        $indexFunction = static fn (\DateTimeInterface $dateTime): string => 'i-'.$dateTime->format('W');

        $collection = new IndexedCollection(self::$events, $indexFunction);
        foreach ($collection as $index => $events) {
            $this->assertSame('i-19', $index);
        }
    }

    public function testItAcceptsAnyObjectTheMatcherCanRead(): void
    {
        $withAttributes = new PropertyEvent(new \DateTime('2012-05-09T10:00:00'), new \DateTime('2012-05-09T17:00:00'));
        $collection = new IndexedCollection([$withAttributes]);

        $this->assertSame([$withAttributes], $collection->find('2012-05-09'));
        $this->assertSame([$withAttributes], $collection->find(new \DateTimeImmutable('2012-05-09T23:00:00')));

        $collection->remove($withAttributes);
        $this->assertCount(0, $collection);

        $custom = new \stdClass();
        $custom->at = new \DateTimeImmutable('2012-05-10T10:00:00');
        $collection = new IndexedCollection(
            [$custom],
            matcher: new EventMatcher(new CallbackBoundsExtractor(static fn (object $event): mixed => $event->at)),
        );

        $this->assertSame([$custom], $collection->find(new Day(new \DateTimeImmutable('2012-05-10'))));
    }

    public function testTheIndexFunctionReceivesImmutableDates(): void
    {
        $received = [];
        $collection = new IndexedCollection(
            [new Event(new \DateTime('2012-05-09T10:00:00'), new \DateTime('2012-05-09T17:00:00'))],
            static function (\DateTimeInterface $dateTime) use (&$received): string {
                $received[] = $dateTime::class;

                return $dateTime->format('Y-m-d');
            },
        );
        $collection->find(new \DateTime('2012-05-09T05:56:00'));

        $this->assertSame([\DateTimeImmutable::class, \DateTimeImmutable::class], $received);
    }

    public function testItIndexesInItsTimezone(): void
    {
        $paris = new \DateTimeZone('Europe/Paris');
        $event = new Event(new \DateTimeImmutable('2026-01-01 23:30', new \DateTimeZone('UTC')), new \DateTimeImmutable('2026-01-02 00:30', new \DateTimeZone('UTC')));
        $collection = new IndexedCollection([$event], timezone: $paris);

        // 23:30 UTC is 00:30 in Paris, the day after.
        $this->assertSame(['2026-01-02' => [$event]], iterator_to_array($collection));
        $this->assertSame([$event], $collection->find(new Day(new \DateTimeImmutable('2026-01-02', $paris))));
        $this->assertSame([], $collection->find(new Day(new \DateTimeImmutable('2026-01-01', $paris))));

        // Whatever the timezone of the date that is looked for.
        $this->assertSame([$event], $collection->find(new \DateTimeImmutable('2026-01-01 23:00', new \DateTimeZone('UTC'))));
        $this->assertSame([$event], $collection->find(new \DateTimeImmutable('2026-01-01 15:00', new \DateTimeZone('America/Los_Angeles'))));
        $this->assertSame([], $collection->find(new \DateTimeImmutable('2026-01-01 22:59', new \DateTimeZone('UTC'))));

        $collection->remove($event);
        $this->assertCount(0, $collection);
    }

    public function testItIndexesInTheDefaultTimezone(): void
    {
        $paris = new \DateTimeZone('Europe/Paris');
        $utc = new \DateTimeZone('UTC');
        $late = new Event(new \DateTimeImmutable('2026-01-01 23:30', $utc), new \DateTimeImmutable('2026-01-02 00:30', $utc));
        $morning = new Event(new \DateTimeImmutable('2026-01-02 10:00', $paris), new \DateTimeImmutable('2026-01-02 11:00', $paris));

        $default = date_default_timezone_get();
        try {
            date_default_timezone_set('Europe/Paris');
            $inParis = new IndexedCollection([$late, $morning]);

            date_default_timezone_set('UTC');
            $inUtc = new IndexedCollection([$late, $morning]);
        } finally {
            date_default_timezone_set($default);
        }

        // Everything is on the 2nd in Paris.
        $this->assertSame(['2026-01-02' => [$late, $morning]], iterator_to_array($inParis));
        $this->assertSame([$late, $morning], $inParis->find(new Day(new \DateTimeImmutable('2026-01-02', $paris))));

        // The first event is on the 1st in UTC.
        $this->assertSame(['2026-01-01' => [$late], '2026-01-02' => [$morning]], iterator_to_array($inUtc));
        $this->assertSame([$morning], $inUtc->find(new Day(new \DateTimeImmutable('2026-01-02', $utc))));
    }

    public function testTheIndexFunctionReceivesDatesInTheTimezoneOfTheCollection(): void
    {
        $received = [];
        $collection = new IndexedCollection(
            [new Event(new \DateTimeImmutable('2026-01-01 23:30', new \DateTimeZone('UTC')))],
            static function (\DateTimeInterface $dateTime) use (&$received): string {
                $received[] = $dateTime->format('Y-m-d H:i e');

                return $dateTime->format('H');
            },
            timezone: new \DateTimeZone('Asia/Tokyo'),
        );

        $this->assertTrue($collection->has(new \DateTimeImmutable('2026-01-01 15:10', new \DateTimeZone('America/Los_Angeles'))));
        $this->assertSame(['2026-01-02 08:30 Asia/Tokyo', '2026-01-02 08:10 Asia/Tokyo'], $received);
    }
}
