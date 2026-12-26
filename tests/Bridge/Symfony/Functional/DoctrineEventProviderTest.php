<?php

declare(strict_types=1);

namespace CalendR\Test\Bridge\Symfony\Functional;

use App\Entity\Booking;
use App\Entity\Draft;
use App\Entity\Event;
use App\Entity\Holiday;
use App\Entity\Meeting;
use App\Entity\Reminder;
use App\Entity\Task;
use App\Type\UtcDateTimeType;
use CalendR\Bridge\Doctrine\ORM\DoctrineEventProvider;
use CalendR\Event\EventManager;
use CalendR\Event\Exception\InvalidEventBounds;
use CalendR\Period\Day;
use CalendR\Period\Hour;
use CalendR\Period\PeriodInterface;
use CalendR\Test\Fixtures\Event\DiscoverableEvent;
use Doctrine\DBAL\Types\DateImmutableType;
use Doctrine\DBAL\Types\DateTimeImmutableType;
use Doctrine\DBAL\Types\DateTimeType;
use Doctrine\DBAL\Types\DateTimeTzImmutableType;
use Doctrine\DBAL\Types\DateTimeTzType;
use Doctrine\DBAL\Types\DateTimeUtcImmutableType;
use Doctrine\DBAL\Types\DateTimeUtcType;
use Doctrine\DBAL\Types\DateType;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\TypeRegistry;
use Doctrine\DBAL\Types\Types;
use Doctrine\DBAL\Types\VarDateTimeImmutableType;
use Doctrine\DBAL\Types\VarDateTimeType;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DependencyInjection\ServiceLocator;

final class DoctrineEventProviderTest extends BaseTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
    }

    public function testItReturnsEvents(): void
    {
        $provider = new DoctrineEventProvider($this->entityManager, Event::class);

        $this->assertCount(6, $provider->getEvents(new \DateTimeImmutable('2024-11-01'), new \DateTimeImmutable('2026-12-01')));
        $this->assertCount(2, $provider->getEvents(new \DateTimeImmutable('2024-11-01'), new \DateTimeImmutable('2025-11-02')));
        $this->assertCount(1, $provider->getEvents(new \DateTimeImmutable('2025-11-25'), new \DateTimeImmutable('2025-12-31')));
        $this->assertCount(0, $provider->getEvents(new \DateTimeImmutable('2026-11-25'), new \DateTimeImmutable('2026-12-31')));
    }

    public function testItGuessesFieldsAndBaseQueryFromAttributes(): void
    {
        $provider = new DoctrineEventProvider($this->entityManager, Event::class);
        $queryBuilder = $provider->getEventsQueryBuilder(new \DateTime('2025-11-01'), new \DateTime('2025-12-01'));

        $this->assertSame(
            'SELECT e FROM App\Entity\Event e WHERE e.begin < :calendr_end AND (e.end > :calendr_begin OR e.begin >= :calendr_begin)',
            $queryBuilder->getDQL(),
        );

        $begin = $queryBuilder->getParameter('calendr_begin');
        $this->assertEquals(new \DateTimeImmutable('2025-11-01'), $begin?->getValue());
        $this->assertInstanceOf(\DateTimeImmutable::class, $begin?->getValue());
        $this->assertSame(Types::DATETIME_IMMUTABLE, $begin?->getType());

        $end = $queryBuilder->getParameter('calendr_end');
        $this->assertEquals(new \DateTimeImmutable('2025-12-01'), $end?->getValue());
        $this->assertInstanceOf(\DateTimeImmutable::class, $end?->getValue());
        $this->assertSame(Types::DATETIME_IMMUTABLE, $end?->getType());

        $this->assertSame($queryBuilder->getDQL(), $provider->getEventsQuery(new \DateTime('2025-11-01'), new \DateTime('2025-12-01'))->getDQL());
    }

    public function testItBindsTheBoundsWithTheTypeOfTheFields(): void
    {
        $queryBuilder = (new DoctrineEventProvider($this->entityManager, Holiday::class))
            ->getEventsQueryBuilder(new \DateTime('2025-11-10 08:00'), new \DateTime('2025-11-10 09:00'));

        $this->assertSame(
            'SELECT evt FROM App\Entity\Holiday evt WHERE evt.startsOn < :calendr_end AND (evt.endsOn > :calendr_begin_as_end OR evt.startsOn >= :calendr_begin)',
            $queryBuilder->getDQL(),
        );
        $this->assertCount(3, $queryBuilder->getParameters());

        // The mutable date type refuses immutable dates.
        $begin = $queryBuilder->getParameter('calendr_begin');
        $this->assertEquals(new \DateTime('2025-11-10 08:00'), $begin?->getValue());
        $this->assertInstanceOf(\DateTime::class, $begin?->getValue());
        $this->assertSame('date', $begin?->getType());

        // ... and the immutable one refuses mutable dates.
        $beginAsEnd = $queryBuilder->getParameter('calendr_begin_as_end');
        $this->assertEquals(new \DateTimeImmutable('2025-11-10 08:00'), $beginAsEnd?->getValue());
        $this->assertInstanceOf(\DateTimeImmutable::class, $beginAsEnd?->getValue());
        $this->assertSame(Types::DATE_IMMUTABLE, $beginAsEnd?->getType());

        // No time in a date field: the end is rounded up to the next day.
        $end = $queryBuilder->getParameter('calendr_end');
        $this->assertEquals(new \DateTime('2025-11-11'), $end?->getValue());
        $this->assertSame('date', $end?->getType());

        // ... unless it is already a day.
        $queryBuilder = (new DoctrineEventProvider($this->entityManager, Holiday::class))
            ->getEventsQueryBuilder(new \DateTime('2025-11-10'), new \DateTime('2025-11-11'));
        $this->assertEquals(new \DateTimeImmutable('2025-11-11'), $queryBuilder->getParameter('calendr_end')?->getValue());
    }

    public function testItUsesAnotherParameterWhenTheFieldsHaveDifferentTypes(): void
    {
        $queryBuilder = (new DoctrineEventProvider($this->entityManager, Holiday::class, endField: 'reopensAt'))
            ->getEventsQueryBuilder(new \DateTime('2025-11-10 08:00'), new \DateTime('2025-11-10 09:00'));

        $this->assertSame(
            'SELECT evt FROM App\Entity\Holiday evt WHERE evt.startsOn < :calendr_end AND (evt.reopensAt > :calendr_begin_as_end OR evt.startsOn >= :calendr_begin)',
            $queryBuilder->getDQL(),
        );
        $this->assertSame('date', $queryBuilder->getParameter('calendr_begin')?->getType());
        $this->assertSame('date', $queryBuilder->getParameter('calendr_end')?->getType());

        $begin = $queryBuilder->getParameter('calendr_begin_as_end');
        $this->assertEquals(new \DateTimeImmutable('2025-11-10 08:00'), $begin?->getValue());
        $this->assertSame(Types::DATETIME_IMMUTABLE, $begin?->getType());
    }

    public function testItBindsDatesAndTimesWhenTheTypeOfTheFieldIsUnknown(): void
    {
        $queryBuilder = (new DoctrineEventProvider($this->entityManager, Task::class, 'notMapped'))
            ->getEventsQueryBuilder(new \DateTime('2025-11-10 08:00'), new \DateTime('2025-11-10 09:00'));

        $this->assertSame(Types::DATETIME_IMMUTABLE, $queryBuilder->getParameter('calendr_begin')?->getType());
        $this->assertEquals(new \DateTimeImmutable('2025-11-10 09:00'), $queryBuilder->getParameter('calendr_end')?->getValue());
    }

    public function testItFindsTheEventsStoredInDateFields(): void
    {
        $dayOff = new Holiday();
        $dayOff->startsOn = new \DateTime('2025-11-10');

        $bridge = new Holiday();
        $bridge->startsOn = new \DateTime('2025-11-10');
        $bridge->endsOn = new \DateTimeImmutable('2025-11-12');
        $bridge->reopensAt = new \DateTimeImmutable('2025-11-12 08:00');

        $this->entityManager->persist($dayOff);
        $this->entityManager->persist($bridge);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $manager = new EventManager(['holidays' => new DoctrineEventProvider($this->entityManager, Holiday::class)]);
        $find = static fn (PeriodInterface $period): array => array_map(
            static fn (Holiday $holiday): ?int => $holiday->id,
            $manager->find($period)->all(),
        );

        // The first day of the period is not lost.
        $this->assertSame([$dayOff->id, $bridge->id], $find(new Day(new \DateTimeImmutable('2025-11-10'))));
        $this->assertSame([$bridge->id], $find(new Day(new \DateTimeImmutable('2025-11-11'))));
        $this->assertSame([], $find(new Day(new \DateTimeImmutable('2025-11-12'))));
        $this->assertSame([], $find(new Day(new \DateTimeImmutable('2025-11-09'))));

        // Periods that are shorter than a day.
        $this->assertSame([$dayOff->id, $bridge->id], $find(new Hour(new \DateTimeImmutable('2025-11-10 00:00'))));
        $this->assertSame([$bridge->id], $find(new Hour(new \DateTimeImmutable('2025-11-10 08:00'))));
        $this->assertSame([$bridge->id], $find(new Hour(new \DateTimeImmutable('2025-11-11 23:00'))));
        $this->assertSame([], $find(new Hour(new \DateTimeImmutable('2025-11-12 00:00'))));

        // A date field for the begin, a date and time field for the end.
        $provider = new DoctrineEventProvider($this->entityManager, Holiday::class, endField: 'reopensAt');
        $ids = static fn (array $holidays): array => array_map(static fn (Holiday $holiday): ?int => $holiday->id, $holidays);

        $this->assertSame([$bridge->id], $ids($provider->getEvents(new \DateTimeImmutable('2025-11-12 07:00'), new \DateTimeImmutable('2025-11-12 08:00'))));
        $this->assertSame([], $ids($provider->getEvents(new \DateTimeImmutable('2025-11-12 08:00'), new \DateTimeImmutable('2025-11-12 09:00'))));
    }

    /**
     * @return iterable<string, array{string, class-string<Type>|null}>
     */
    public static function provideDateTimeFields(): iterable
    {
        yield 'mutable type' => ['mutable', null];
        yield 'custom type that has its own name' => ['utc', null];
        yield 'custom type that replaces the mutable one' => ['mutable', UtcDateTimeType::class];

        // Since DBAL 4.6.
        if (class_exists(DateTimeUtcType::class)) {
            yield 'UTC type of Doctrine' => ['mutable', DateTimeUtcType::class];
        }
    }

    /**
     * @param class-string<Type>|null $datetimeType
     */
    #[DataProvider('provideDateTimeFields')]
    public function testItFindsTheEventsWhateverTheTypeOfTheFieldIs(string $field, ?string $datetimeType): void
    {
        $timezone = date_default_timezone_get();
        $originalType = Type::getType('datetime')::class;

        try {
            // Not UTC: a type that converts the dates to UTC does something.
            date_default_timezone_set('Europe/Paris');
            Type::overrideType('datetime', $datetimeType ?? $originalType);

            foreach (['2025-11-10 07:59:59', '2025-11-10 08:00:00', '2025-11-10 08:59:59', '2025-11-10 09:00:00'] as $begin) {
                $this->entityManager->persist(new Booking($begin));
            }
            $this->entityManager->flush();
            $this->entityManager->clear();

            $provider = new DoctrineEventProvider($this->entityManager, Booking::class, $field);
            $hour = new Hour(new \DateTimeImmutable('2025-11-10 08:00'));

            $this->assertSame([2, 3], self::getBookingIds($provider->getEvents($hour->getBegin(), $hour->getEnd())));

            // With an end field: the instants located at the begin of the period are kept.
            $provider = new DoctrineEventProvider($this->entityManager, Booking::class, $field, $field);

            $this->assertSame([2, 3], self::getBookingIds($provider->getEvents($hour->getBegin(), $hour->getEnd())));
        } finally {
            Type::overrideType('datetime', $originalType);
            date_default_timezone_set($timezone);
        }
    }

    public function testItRoundsTheEndUpForTheCustomTypesWithoutTime(): void
    {
        foreach (['2025-11-09', '2025-11-10', '2025-11-11'] as $day) {
            $this->entityManager->persist(new Booking($day));
        }
        $this->entityManager->flush();

        $provider = new DoctrineEventProvider($this->entityManager, Booking::class, 'day');
        $hour = new Hour(new \DateTimeImmutable('2025-11-10 00:00'));

        $this->assertSame([2], self::getBookingIds($provider->getEvents($hour->getBegin(), $hour->getEnd())));
        $this->assertSame('custom_date', $provider->getEventsQueryBuilder($hour->getBegin(), $hour->getEnd())->getParameter('calendr_end')?->getType());
    }

    /**
     * @return iterable<string, array{class-string<Type>, class-string<\DateTimeInterface>}>
     */
    public static function provideDoctrineTypes(): iterable
    {
        yield 'date' => [DateType::class, \DateTime::class];
        yield 'date_immutable' => [DateImmutableType::class, \DateTimeImmutable::class];
        yield 'datetime' => [DateTimeType::class, \DateTime::class];
        yield 'datetime_immutable' => [DateTimeImmutableType::class, \DateTimeImmutable::class];
        yield 'datetimetz' => [DateTimeTzType::class, \DateTime::class];
        yield 'datetimetz_immutable' => [DateTimeTzImmutableType::class, \DateTimeImmutable::class];
        yield 'vardatetime' => [VarDateTimeType::class, \DateTime::class];
        yield 'vardatetime_immutable' => [VarDateTimeImmutableType::class, \DateTimeImmutable::class];

        // Since DBAL 4.6.
        if (class_exists(DateTimeUtcType::class)) {
            yield 'datetime_utc' => [DateTimeUtcType::class, \DateTime::class];
            yield 'datetime_utc_immutable' => [DateTimeUtcImmutableType::class, \DateTimeImmutable::class];
        }
    }

    /**
     * @param class-string<Type>               $type
     * @param class-string<\DateTimeInterface> $dateClass
     */
    #[DataProvider('provideDoctrineTypes')]
    public function testItGivesTheTypesTheDatesTheyAccept(string $type, string $dateClass): void
    {
        $originalType = Type::getType('datetime')::class;

        try {
            Type::overrideType('datetime', $type);

            $begin = (new DoctrineEventProvider($this->entityManager, Booking::class, 'mutable'))
                ->getEventsQueryBuilder(new \DateTimeImmutable('2025-11-10'), new \DateTimeImmutable('2025-11-11'))
                ->getParameter('calendr_begin')
                ?->getValue();

            $this->assertInstanceOf($dateClass, $begin);
            $this->assertStringStartsWith(
                '2025-11-10',
                Type::getType('datetime')->convertToDatabaseValue($begin, $this->entityManager->getConnection()->getDatabasePlatform()),
            );
        } finally {
            Type::overrideType('datetime', $originalType);
        }
    }

    public function testItUsesTheTypesOfTheConnection(): void
    {
        $configuration = $this->entityManager->getConnection()->getConfiguration();
        if (!method_exists($configuration, 'setTypeProvider')) {
            $this->markTestSkipped('The connections have their own types since DBAL 4.6.');
        }

        // Not the type that has this name in the global registry: this one has a time, and refuses immutable dates.
        $configuration->setTypeProvider(new TypeRegistry(['custom_date' => new UtcDateTimeType()]));

        $end = (new DoctrineEventProvider($this->entityManager, Booking::class, 'day'))
            ->getEventsQueryBuilder(new \DateTimeImmutable('2025-11-10 08:00'), new \DateTimeImmutable('2025-11-10 09:00'))
            ->getParameter('calendr_end')
            ?->getValue();

        $this->assertInstanceOf(\DateTime::class, $end);
        $this->assertSame('2025-11-10 09:00', $end->format('Y-m-d H:i'));
    }

    /**
     * @param array<object> $bookings
     *
     * @return list<int|null>
     */
    private static function getBookingIds(array $bookings): array
    {
        return array_map(static fn (Booking $booking): ?int => $booking->id, array_values($bookings));
    }

    public function testItWritesTheBoundsInTheDefaultTimezone(): void
    {
        $paris = new \DateTimeZone('Europe/Paris');
        $queryBuilder = (new DoctrineEventProvider($this->entityManager, Event::class))
            ->getEventsQueryBuilder(new \DateTime('2025-11-10', $paris), new \DateTime('2025-11-11', $paris));

        // The values of the database are read in the default timezone, the bounds are compared with them as they are written.
        $this->assertSame('UTC', date_default_timezone_get());
        $this->assertSame('2025-11-09 23:00:00 UTC', $queryBuilder->getParameter('calendr_begin')?->getValue()->format('Y-m-d H:i:s e'));
        $this->assertSame('2025-11-10 23:00:00 UTC', $queryBuilder->getParameter('calendr_end')?->getValue()->format('Y-m-d H:i:s e'));

        // Another parameter for the end field: the same instant.
        $queryBuilder = (new DoctrineEventProvider($this->entityManager, Holiday::class, endField: 'reopensAt'))
            ->getEventsQueryBuilder(new \DateTime('2025-11-10', $paris), new \DateTime('2025-11-11', $paris));
        $this->assertSame('2025-11-09 23:00:00 UTC', $queryBuilder->getParameter('calendr_begin_as_end')?->getValue()->format('Y-m-d H:i:s e'));

        // A date field: the end is rounded up to the next day of the default timezone.
        $this->assertSame('2025-11-09 23:00:00 UTC', $queryBuilder->getParameter('calendr_begin')?->getValue()->format('Y-m-d H:i:s e'));
        $this->assertSame('2025-11-11 00:00:00 UTC', $queryBuilder->getParameter('calendr_end')?->getValue()->format('Y-m-d H:i:s e'));

        // ... unless it is already a day in it.
        $tokyo = new \DateTimeZone('Asia/Tokyo');
        $queryBuilder = (new DoctrineEventProvider($this->entityManager, Holiday::class))
            ->getEventsQueryBuilder(new \DateTime('2025-11-10 09:00', $tokyo), new \DateTime('2025-11-11 09:00', $tokyo));
        $this->assertSame('2025-11-11 00:00:00 UTC', $queryBuilder->getParameter('calendr_end')?->getValue()->format('Y-m-d H:i:s e'));
    }

    public function testItFindsTheEventsOfAPeriodInAnotherTimezone(): void
    {
        foreach (['2025-11-09 22:59:59', '2025-11-09 23:00:00', '2025-11-10 22:59:59', '2025-11-10 23:00:00'] as $at) {
            $reminder = new Reminder();
            $reminder->at = new \DateTimeImmutable($at);
            $this->entityManager->persist($reminder);
        }

        // A date field: read as midnight in the default timezone, the evening of the 10th in New York.
        $holiday = new Holiday();
        $holiday->startsOn = new \DateTime('2025-11-11');
        $this->entityManager->persist($holiday);

        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->assertSame('UTC', date_default_timezone_get());

        // The 10th in Paris is from the 9th 23:00 to the 10th 23:00 in UTC.
        $day = new Day(new \DateTimeImmutable('2025-11-10', new \DateTimeZone('Europe/Paris')));
        $reminders = (new DoctrineEventProvider($this->entityManager, Reminder::class))->getEvents($day->getBegin(), $day->getEnd());

        $this->assertSame(
            ['2025-11-09 23:00:00', '2025-11-10 22:59:59'],
            array_map(static fn (Reminder $reminder): string => $reminder->at->format('Y-m-d H:i:s'), $reminders),
        );

        $manager = new EventManager([
            'reminders' => new DoctrineEventProvider($this->entityManager, Reminder::class),
            'holidays' => new DoctrineEventProvider($this->entityManager, Holiday::class),
        ]);

        $this->assertCount(2, $manager->find($day, ['providers' => 'reminders']));
        $this->assertCount(0, $manager->find($day, ['providers' => 'holidays']));
        $this->assertCount(1, $manager->find(new Day(new \DateTimeImmutable('2025-11-11', new \DateTimeZone('Europe/Paris'))), ['providers' => 'holidays']));

        $newYork = new \DateTimeZone('America/New_York');
        $this->assertCount(1, $manager->find(new Day(new \DateTimeImmutable('2025-11-10', $newYork)), ['providers' => 'holidays']));
        $this->assertCount(0, $manager->find(new Day(new \DateTimeImmutable('2025-11-11', $newYork)), ['providers' => 'holidays']));
    }

    public function testItGivesTheOptionsToTheRepositoryMethod(): void
    {
        $provider = new DoctrineEventProvider($this->entityManager, Event::class);
        $begin = new \DateTimeImmutable('2024-11-01');
        $end = new \DateTimeImmutable('2026-12-01');

        $this->assertCount(6, $provider->getEvents($begin, $end));
        $this->assertCount(2, $provider->getEvents($begin, $end, ['max_id' => 2]));
    }

    public function testItAcceptsExplicitFieldsAndRepositoryMethod(): void
    {
        // Explicit fields win over the attributes, which are on methods here.
        $provider = new DoctrineEventProvider($this->entityManager, Meeting::class, 'startsAt', 'startsAt');

        $this->assertSame(
            'SELECT evt FROM App\Entity\Meeting evt WHERE evt.startsAt < :calendr_end AND (evt.startsAt > :calendr_begin OR evt.startsAt >= :calendr_begin)',
            $provider->getEventsQueryBuilder(new \DateTimeImmutable('2025-11-01'), new \DateTimeImmutable('2025-12-01'))->getDQL(),
        );

        $provider = new DoctrineEventProvider($this->entityManager, Event::class, endField: 'begin');

        $this->assertSame(
            'SELECT e FROM App\Entity\Event e WHERE e.begin < :calendr_end AND (e.begin > :calendr_begin OR e.begin >= :calendr_begin)',
            $provider->getEventsQueryBuilder(new \DateTimeImmutable('2025-11-01'), new \DateTimeImmutable('2025-12-01'))->getDQL(),
        );
    }

    public function testItQueriesEntitiesWithoutAttributes(): void
    {
        foreach (['2025-11-09 23:59:59', '2025-11-10 00:00:00', '2025-11-11 00:00:00'] as $dueAt) {
            $task = new Task();
            $task->dueAt = new \DateTimeImmutable($dueAt);
            $this->entityManager->persist($task);
        }
        $this->entityManager->flush();

        $begin = new \DateTimeImmutable('2025-11-10');
        $end = new \DateTimeImmutable('2025-11-11');

        // Without end field, tasks are instants.
        $provider = new DoctrineEventProvider($this->entityManager, Task::class, 'dueAt');

        $this->assertSame(
            'SELECT evt FROM App\Entity\Task evt WHERE evt.dueAt >= :calendr_begin AND evt.dueAt < :calendr_end',
            $provider->getEventsQueryBuilder($begin, $end)->getDQL(),
        );
        $this->assertCount(1, $provider->getEvents($begin, $end));

        $provider = new DoctrineEventProvider($this->entityManager, Task::class, 'dueAt', 'dueAt');

        $this->assertSame(
            'SELECT evt FROM App\Entity\Task evt WHERE evt.dueAt < :calendr_end AND (evt.dueAt > :calendr_begin OR evt.dueAt >= :calendr_begin)',
            $provider->getEventsQueryBuilder($begin, $end)->getDQL(),
        );
        $this->assertCount(1, $provider->getEvents($begin, $end));
    }

    public function testEventsWithoutEndFieldAreInstants(): void
    {
        foreach (['2025-11-09 23:59:59', '2025-11-10 00:00:00', '2025-11-10 12:00:00', '2025-11-11 00:00:00'] as $at) {
            $reminder = new Reminder();
            $reminder->at = new \DateTimeImmutable($at);
            $this->entityManager->persist($reminder);
        }
        $this->entityManager->flush();

        $provider = new DoctrineEventProvider($this->entityManager, Reminder::class);
        $begin = new \DateTimeImmutable('2025-11-10');
        $end = new \DateTimeImmutable('2025-11-11');

        $this->assertSame(
            'SELECT evt FROM App\Entity\Reminder evt WHERE evt.at >= :calendr_begin AND evt.at < :calendr_end',
            $provider->getEventsQueryBuilder($begin, $end)->getDQL(),
        );
        $this->assertSame(
            ['2025-11-10 00:00:00', '2025-11-10 12:00:00'],
            array_map(static fn (Reminder $reminder): string => $reminder->at->format('Y-m-d H:i:s'), $provider->getEvents($begin, $end)),
        );
    }

    public function testItFailsWhenTheBeginIsNotAMappedField(): void
    {
        $provider = new DoctrineEventProvider($this->entityManager, Meeting::class);

        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('Unable to guess the field to query for "App\Entity\Meeting": #[CalendR\Event\Attribute\EventBegin] is on "getBegin", which is not a mapped field. Give the field name explicitly.');

        $provider->getEvents(new \DateTimeImmutable('2025-11-01'), new \DateTimeImmutable('2025-12-01'));
    }

    public function testItFailsWhenTheEndIsNotAMappedField(): void
    {
        $provider = new DoctrineEventProvider($this->entityManager, Meeting::class, 'startsAt');

        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('Unable to guess the field to query for "App\Entity\Meeting": #[CalendR\Event\Attribute\EventEnd] is on "getEnd", which is not a mapped field. Give the field name explicitly.');

        $provider->getEvents(new \DateTimeImmutable('2025-11-01'), new \DateTimeImmutable('2025-12-01'));
    }

    public function testItFailsWhenAnAttributeIsOnAPropertyThatIsNotMapped(): void
    {
        $provider = new DoctrineEventProvider($this->entityManager, Draft::class);

        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('Unable to guess the field to query for "App\Entity\Draft": #[CalendR\Event\Attribute\EventBegin] is on "at", which is not a mapped field. Give the field name explicitly.');

        $provider->getEvents(new \DateTimeImmutable('2025-11-01'), new \DateTimeImmutable('2025-12-01'));
    }

    public function testItFailsWithoutFieldNorAttribute(): void
    {
        $provider = new DoctrineEventProvider($this->entityManager, \stdClass::class);

        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('Class "stdClass" has no property or method with the #[CalendR\Event\Attribute\EventBegin] attribute.');

        $provider->getEvents(new \DateTimeImmutable('2025-11-01'), new \DateTimeImmutable('2025-12-01'));
    }

    public function testItFailsWhenTheQueryBuilderMethodOptionIsNotAMethodName(): void
    {
        $provider = new DoctrineEventProvider($this->entityManager, DiscoverableEvent::class, 'at');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The "query_builder_method" option of #[AsEvent] on "CalendR\Test\Fixtures\Event\DiscoverableEvent" must be the name of a repository method, or a service id and the name of its method.');

        $provider->getEvents(new \DateTimeImmutable('2025-11-01'), new \DateTimeImmutable('2025-12-01'));
    }

    public function testItFailsWhenTheRepositoryMethodDoesNotExist(): void
    {
        $provider = new DoctrineEventProvider($this->entityManager, Event::class, queryBuilderMethod: 'missing');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"App\Repository\EventRepository" has no "missing()" method to create the query builder of "App\Entity\Event".');

        $provider->getEvents(new \DateTimeImmutable('2025-11-01'), new \DateTimeImmutable('2025-12-01'));
    }

    public function testItFailsWhenTheRepositoryMethodDoesNotReturnAQueryBuilder(): void
    {
        $provider = new DoctrineEventProvider($this->entityManager, Event::class, queryBuilderMethod: 'notAQueryBuilder');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"App\Repository\EventRepository::notAQueryBuilder()" must return a "Doctrine\ORM\QueryBuilder", "string" returned.');

        $provider->getEvents(new \DateTimeImmutable('2025-11-01'), new \DateTimeImmutable('2025-12-01'));
    }

    public function testItFailsWhenTheQueryBuilderHasNoRootAlias(): void
    {
        $provider = new DoctrineEventProvider($this->entityManager, Event::class, queryBuilderMethod: 'createQueryBuilderWithoutRoot');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The query builder used to find "App\Entity\Event" events has no root alias.');

        $provider->getEvents(new \DateTimeImmutable('2025-11-01'), new \DateTimeImmutable('2025-12-01'));
    }

    public function testAClosureCanGiveTheQueryBuilder(): void
    {
        $provider = new DoctrineEventProvider(
            $this->entityManager,
            Event::class,
            queryBuilderMethod: fn (array $options): QueryBuilder => $this->entityManager
                ->createQueryBuilder()
                ->select('e')
                ->from(Event::class, 'e')
                ->andWhere('e.id <= '.$options['max_id']),
        );

        $this->assertCount(2, $provider->getEvents(new \DateTimeImmutable('2025-11-01'), new \DateTimeImmutable('2025-12-01'), ['max_id' => 2]));
    }

    public function testAServiceCanGiveTheQueryBuilder(): void
    {
        $provider = new DoctrineEventProvider(
            $this->entityManager,
            Event::class,
            queryBuilderMethod: ['queries', 'createCalendarQueryBuilder'],
            services: new ServiceLocator(['queries' => fn (): object => $this->entityManager->getRepository(Event::class)]),
        );

        $this->assertCount(2, $provider->getEvents(new \DateTimeImmutable('2025-11-01'), new \DateTimeImmutable('2025-12-01'), ['max_id' => 2]));
    }

    public static function provideContainersWithoutTheService(): iterable
    {
        yield 'no container' => [null];
        yield 'not in the container' => [new ServiceLocator([])];
    }

    #[DataProvider('provideContainersWithoutTheService')]
    public function testItFailsWhenTheServiceIsNotAvailable(?ServiceLocator $services): void
    {
        $provider = new DoctrineEventProvider($this->entityManager, Event::class, queryBuilderMethod: ['queries', 'create'], services: $services);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The service "queries", which creates the query builder of "App\Entity\Event", is not available. With the Symfony bundle, add the "calendr.event_query_builder" tag to it.');

        $provider->getEvents(new \DateTimeImmutable('2025-11-01'), new \DateTimeImmutable('2025-12-01'));
    }

    public static function provideInvalidMethods(): iterable
    {
        yield 'empty' => [[]];
        yield 'no method' => [['queries']];
        yield 'service that is not a string' => [[42, 'create']];
        yield 'method that is not a string' => [['queries', 42]];
    }

    #[DataProvider('provideInvalidMethods')]
    public function testItFailsWhenTheServiceMethodIsInvalid(array $method): void
    {
        $provider = new DoctrineEventProvider($this->entityManager, Event::class, queryBuilderMethod: $method);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('must be the name of a repository method, or a service id and the name of its method.');

        $provider->getEvents(new \DateTimeImmutable('2025-11-01'), new \DateTimeImmutable('2025-12-01'));
    }
}
