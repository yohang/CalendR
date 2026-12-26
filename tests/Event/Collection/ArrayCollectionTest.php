<?php

declare(strict_types=1);

namespace CalendR\Test\Event\Collection;

use CalendR\Event\Bounds\CallbackBoundsExtractor;
use CalendR\Event\Collection\ArrayCollection;
use CalendR\Event\Event;
use CalendR\Event\EventMatcher;
use CalendR\Period\Day;
use CalendR\Period\PeriodInterface;
use CalendR\Period\Year;
use CalendR\Test\Fixtures\Event\PropertyEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;

final class ArrayCollectionTest extends TestCase
{
    use ProphecyTrait;

    private static array $events = [];
    private ArrayCollection $collection;

    protected function setUp(): void
    {
        $this->collection = new ArrayCollection(self::$events);
    }

    public static function setUpBeforeClass(): void
    {
        self::$events = [
            new Event(new \DateTime('2012-05-09T10:00:00'), new \DateTime('2012-05-09T17:00:00'), 'event-a'),
            new Event(new \DateTime('2012-05-10T10:00:00'), new \DateTime('2012-05-10T17:00:00'), 'event-b'),
            new Event(new \DateTime('2012-05-11T10:00:00'), new \DateTime('2012-05-11T17:00:00'), 'event-c'),
            new Event(new \DateTime('2012-05-12T10:00:00'), new \DateTime('2012-05-12T17:00:00'), 'event-d'),
            new Event(new \DateTime('2012-05-13T10:00:00'), new \DateTime('2012-05-13T17:00:00'), 'event-e'),
        ];
    }

    public function testConstruct(): void
    {
        $this->assertCount(5, $this->collection);
    }

    public function getAddData(): array
    {
        return [
            [new Event(new \DateTime('2012-05-03T10:00:00'), new \DateTime('2012-05-03T18:00:00'), 'event-1'), 6],
            [new Event(new \DateTime('2012-05-03T13:00:00'), new \DateTime('2012-05-03T16:00:00'), 'event-2'), 7],
            [new Event(new \DateTime('2012-05-05T13:00:00'), new \DateTime('2012-05-05T16:00:00'), 'event-3'), 8],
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
        yield [new \DateTime('2012-05-09T11:56:00'), 1, 0];
        yield [new \DateTimeImmutable('2012-05-09T11:56:00'), 1, 0];
        yield [new \DateTimeImmutable('2012-05-09T17:00:00'), 0, null];
        yield [new Day(new \DateTime('2012-05-09')), 1, 0];
        yield [new Day(new \DateTime('2011-05-09')), 0, null];
        yield [new Year(new \DateTime('2012-01-01')), 5, 0];
    }

    #[DataProvider('findProvider')]
    public function testFind(\DateTimeInterface|PeriodInterface $index, int $count, ?int $eventIndex): void
    {
        $events = $this->collection->find($index);
        $this->assertCount($count, $events);
        if ($count > 0) {
            $this->assertSame(self::$events[$eventIndex], $events[0]);
        }
    }

    #[DataProvider('findProvider')]
    public function testHas(\DateTimeInterface|PeriodInterface $index, int $count): void
    {
        $this->assertSame($count > 0, $this->collection->has($index));
    }

    public function testAll(): void
    {
        foreach ($this->collection->all() as $index => $event) {
            $this->assertSame(self::$events[$index], $event);
        }
        $this->assertCount(\count($this->collection), $this->collection->all());
    }

    public function testIterationIsIndexed(): void
    {
        $collection = new ArrayCollection(self::$events);
        foreach ($collection as $index => $events) {
            $this->assertIsInt($index);
            $this->assertInstanceOf(Event::class, $events);
        }
    }

    public function testItFindsNothingWithAStringIndex(): void
    {
        $this->assertSame([], $this->collection->find('2012-05-09'));
        $this->assertFalse($this->collection->has('2012-05-09'));
    }

    public function testAllIsAListAfterARemoval(): void
    {
        $this->collection->remove(self::$events[0]);

        $this->assertSame(\array_slice(self::$events, 1), $this->collection->all());
    }

    public function testItAcceptsAnyObjectTheMatcherCanRead(): void
    {
        $withAttributes = new PropertyEvent(new \DateTimeImmutable('2012-05-09T10:00:00'), new \DateTimeImmutable('2012-05-09T17:00:00'));
        $collection = new ArrayCollection([$withAttributes]);

        $this->assertSame([$withAttributes], $collection->find(new Day(new \DateTimeImmutable('2012-05-09'))));
        $this->assertSame([$withAttributes], $collection->find(new \DateTimeImmutable('2012-05-09T12:00:00')));
        $this->assertSame([], $collection->find(new \DateTimeImmutable('2012-05-09T17:00:00')));

        $custom = new \stdClass();
        $custom->at = new \DateTimeImmutable('2012-05-09T10:00:00');
        $collection = new ArrayCollection([$custom], new EventMatcher(new CallbackBoundsExtractor(static fn (object $event): mixed => $event->at)));

        $this->assertSame([$custom], $collection->find(new Day(new \DateTimeImmutable('2012-05-09'))));
        $this->assertSame([$custom], $collection->find(new \DateTimeImmutable('2012-05-09T10:00:00')));
        $this->assertSame([], $collection->find(new \DateTimeImmutable('2012-05-09T10:00:01')));
    }
}
