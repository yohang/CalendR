<?php

declare(strict_types=1);

namespace CalendR\Test\Event;

use CalendR\Event\Bounds\CallbackBoundsExtractor;
use CalendR\Event\Collection\CollectionInterface;
use CalendR\Event\Event;
use CalendR\Event\EventManager;
use CalendR\Event\EventMatcher;
use CalendR\Event\Exception\DuplicateProvider;
use CalendR\Event\Exception\NoProviderFound;
use CalendR\Event\Provider\ArrayProvider;
use CalendR\Event\Provider\ProviderInterface;
use CalendR\Event\Provider\ProviderSourceInterface;
use CalendR\Period\Day;
use CalendR\Period\Month;
use CalendR\Period\PeriodFactoryInterface;
use CalendR\Period\PeriodInterface;
use CalendR\Test\Fixtures\Event\PropertyEvent;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;

final class ManagerTest extends TestCase
{
    use ProphecyTrait;

    protected EventManager $object;

    protected function setUp(): void
    {
        $basic1 = new ArrayProvider();
        $this->object = new EventManager(['basic-1' => $basic1]);
        $this->object->addProvider('basic-2', $basic2 = new ArrayProvider());

        $basic1->add(new Event(new \DateTimeImmutable('2012-01-01'), new \DateTimeImmutable('2012-01-03'), 'event-1'));
        $basic2->add(new Event(new \DateTimeImmutable('2012-01-04'), new \DateTimeImmutable('2012-01-05'), 'event-2'));
    }

    public function testFind(): void
    {
        $factory = $this->prophesize(PeriodFactoryInterface::class)->reveal();

        $this->assertCount(0, $this->object->find(new Day(new \DateTimeImmutable('00:00:00'), $factory)));
        $this->assertCount(1, $this->object->find(new Day(new \DateTimeImmutable('2012-01-01 00:00:00'), $factory)));
        $this->assertCount(1, $this->object->find(new Day(new \DateTimeImmutable('2012-01-04 00:00:00'), $factory)));

        $this->assertCount(2, $this->object->find(new Month(new \DateTimeImmutable('2012-01-01 00:00:00'), $factory)));

        $this->assertCount(1, $this->object->find(
            new Month(new \DateTimeImmutable('2012-01-01'), $factory),
            ['providers' => 'basic-1']
        ));
        $this->assertCount(1, $this->object->find(
            new Month(new \DateTimeImmutable('2012-01-01'), $factory),
            ['providers' => ['basic-2']]
        ));
        $this->assertCount(2, $this->object->find(
            new Month(new \DateTimeImmutable('2012-01-01'), $factory),
            ['providers' => ['basic-1', 'basic-2']]
        ));
        $this->assertCount(2, $this->object->find(
            new Month(new \DateTimeImmutable('2012-01-01'), $factory),
            ['providers' => []]
        ));
    }

    public function testFindWithoutProvider(): void
    {
        $this->expectException(NoProviderFound::class);

        $manager = new EventManager();
        $manager->find(new Day(new \DateTimeImmutable('00:00:00'), $this->prophesize(PeriodFactoryInterface::class)->reveal()));
    }

    public function testCollectionInstantiator(): void
    {
        $provider = $this->createMock(ProviderInterface::class);
        $provider->method('getEvents')->willReturn([]);

        $collectionMock = $this->createMock(CollectionInterface::class);
        $manager = new EventManager(
            ['provider' => $provider],
            collectionInstantiator: static function () use ($collectionMock): CollectionInterface {
                return $collectionMock;
            },
        );

        $period = $this->createMock(PeriodInterface::class);
        $period->method('getBegin')->willReturn(new \DateTimeImmutable('2025-12-01'));
        $period->method('getEnd')->willReturn(new \DateTimeImmutable('2025-12-02'));

        $this->assertSame(
            $collectionMock,
            $manager->find($period),
        );
    }

    public function testItOnlyKeepsEventsThatOverlapThePeriod(): void
    {
        $inside = new Event(new \DateTimeImmutable('2025-12-01 10:00'), new \DateTimeImmutable('2025-12-01 11:00'));
        $endsAtPeriodBegin = new Event(new \DateTimeImmutable('2025-11-30 22:00'), new \DateTimeImmutable('2025-12-01 00:00'));
        $instantAtPeriodBegin = new PropertyEvent(new \DateTimeImmutable('2025-12-01 00:00'));

        $provider = $this->createMock(ProviderInterface::class);
        $provider->method('getEvents')->willReturn([$inside, $endsAtPeriodBegin, $instantAtPeriodBegin]);

        $manager = new EventManager(['provider' => $provider]);

        $this->assertSame(
            [$inside, $instantAtPeriodBegin],
            $manager->find(new Day(new \DateTimeImmutable('2025-12-01')))->all(),
        );
    }

    public function testItGivesItsMatcherToTheCollection(): void
    {
        $event = new \stdClass();
        $event->at = new \DateTimeImmutable('2025-12-01 10:00');

        $provider = $this->createMock(ProviderInterface::class);
        $provider->method('getEvents')->willReturn([$event]);

        $manager = new EventManager(
            ['provider' => $provider],
            matcher: new EventMatcher(new CallbackBoundsExtractor(static fn (object $event): mixed => $event->at)),
        );

        $collection = $manager->find(new Day(new \DateTimeImmutable('2025-12-01')));

        $this->assertSame([$event], $collection->find(new \DateTimeImmutable('2025-12-01 10:00')));
        $this->assertSame([], $collection->find(new \DateTimeImmutable('2025-12-01 11:00')));
    }

    public function testProviderSourcesAreOnlyAskedWhenEventsAreSearched(): void
    {
        $provider = new ArrayProvider();
        $provider->add(new Event(new \DateTimeImmutable('2025-12-01 10:00'), new \DateTimeImmutable('2025-12-01 11:00')));

        $unused = $this->createMock(ProviderSourceInterface::class);
        $unused->expects($this->never())->method('getProviders');
        (new EventManager())->addProviderSource($unused);

        $source = $this->createMock(ProviderSourceInterface::class);
        $source->expects($this->once())->method('getProviders')->willReturn(['lazy' => $provider]);

        $manager = new EventManager();
        $manager->addProviderSource($source);

        $day = new Day(new \DateTimeImmutable('2025-12-01'));
        $this->assertCount(1, $manager->find($day));
        $this->assertCount(1, $manager->find($day, ['providers' => 'lazy']), 'Sources are asked once.');
    }

    public function testProviderSourcesDoNotReplaceProviders(): void
    {
        $explicit = new ArrayProvider();
        $explicit->add(new Event(new \DateTimeImmutable('2025-12-01 10:00'), new \DateTimeImmutable('2025-12-01 11:00')));

        $source = $this->createStub(ProviderSourceInterface::class);
        $source->method('getProviders')->willReturn(['name' => new ArrayProvider(), 'other' => $explicit]);

        $manager = new EventManager(['name' => $explicit]);
        $manager->addProviderSource($source);

        $day = new Day(new \DateTimeImmutable('2025-12-01'));
        $this->assertCount(1, $manager->find($day, ['providers' => 'name']));
        $this->assertCount(2, $manager->find($day));
    }

    public function testProviderSourcesCannotGiveTheSameNameTwice(): void
    {
        $source = $this->createStub(ProviderSourceInterface::class);
        $source->method('getProviders')->willReturnCallback(static function (): \Generator {
            yield 'agenda' => new ArrayProvider();
            yield 'agenda' => new ArrayProvider();
        });

        $manager = new EventManager(['explicit' => new ArrayProvider()]);
        $manager->addProviderSource($source);
        $day = new Day(new \DateTimeImmutable('2025-12-01'));

        // Not only the first time.
        foreach ([1, 2] as $ignored) {
            try {
                $manager->find($day);
                $this->fail('A DuplicateProvider exception was expected.');
            } catch (DuplicateProvider $exception) {
                $this->assertSame(
                    'Several event providers are named "agenda". Provider names must be unique: when they come from #[CalendR\Event\Attribute\AsEvent], give each class its own "provider".',
                    $exception->getMessage(),
                );
            }
        }
    }

    public function testTwoProviderSourcesCannotGiveTheSameName(): void
    {
        $manager = new EventManager();
        $manager->addProviderSource($this->createSource(['agenda' => new ArrayProvider()]));
        $day = new Day(new \DateTimeImmutable('2025-12-01'));
        $this->assertCount(0, $manager->find($day));

        // A source added after the first search is checked against the previous ones.
        $manager->addProviderSource($this->createSource(['other' => new ArrayProvider()]));
        $this->assertCount(0, $manager->find($day));

        $manager->addProviderSource($this->createSource(['agenda' => new ArrayProvider()]));
        $this->expectException(DuplicateProvider::class);
        $manager->find($day);
    }

    /**
     * @param array<string, ArrayProvider> $providers
     */
    private function createSource(array $providers): ProviderSourceInterface
    {
        $source = $this->createStub(ProviderSourceInterface::class);
        $source->method('getProviders')->willReturn($providers);

        return $source;
    }
}
