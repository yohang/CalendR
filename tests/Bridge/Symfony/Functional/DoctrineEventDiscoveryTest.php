<?php

declare(strict_types=1);

namespace CalendR\Test\Bridge\Symfony\Functional;

use App\Calendar\ShiftQueries;
use App\Entity\Event;
use App\Entity\Reminder;
use App\Entity\Shift;
use CalendR\Bridge\Doctrine\ORM\DoctrineEventClassLocator;
use CalendR\Bridge\Doctrine\ORM\DoctrineEventProvider;
use CalendR\Bridge\Doctrine\ORM\DoctrineProviderSource;
use CalendR\Event\Discovery\EventClassLocatorInterface;
use CalendR\Event\EventManager;
use CalendR\Period\Day;
use CalendR\Period\Month;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;

final class DoctrineEventDiscoveryTest extends BaseTestCase
{
    private ManagerRegistry $doctrine;

    protected function setUp(): void
    {
        parent::setUp();

        $this->doctrine = self::getContainer()->get('doctrine');
    }

    public function testEntitiesWithTheAttributeAreLocated(): void
    {
        // Meeting, Draft and Task have no #[AsEvent] attribute.
        $this->assertSame([Event::class, Reminder::class, Shift::class], (new DoctrineEventClassLocator($this->doctrine))->getEventClasses());
    }

    public function testLocatedClassesHaveAProviderNamedAfterTheAttribute(): void
    {
        $source = new DoctrineProviderSource($this->doctrine, new DoctrineEventClassLocator($this->doctrine));
        $providers = iterator_to_array($source->getProviders());

        $this->assertSame(['events', Reminder::class, 'shifts'], array_keys($providers));
        $this->assertContainsOnlyInstancesOf(DoctrineEventProvider::class, $providers);
        // The provider reads the "query_builder_method" option of #[AsEvent].
        $this->assertCount(2, $providers['events']->getEvents(new \DateTimeImmutable('2024-11-01'), new \DateTimeImmutable('2026-12-01'), ['max_id' => 2]));
    }

    public function testProvidersAreOnlyBuiltForTheLocatedClasses(): void
    {
        $locator = $this->createStub(EventClassLocatorInterface::class);
        $locator->method('getEventClasses')->willReturn([Reminder::class]);

        $providers = iterator_to_array((new DoctrineProviderSource($this->doctrine, $locator))->getProviders());

        $this->assertSame([Reminder::class], array_keys($providers));
    }

    public function testTheEventManagerFindsTheirEvents(): void
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $this->doctrine->getManager();
        $reminder = new Reminder();
        $reminder->at = new \DateTimeImmutable('2025-11-03 09:00');
        $entityManager->persist($reminder);
        $entityManager->flush();

        /** @var EventManager $eventManager */
        $eventManager = self::getContainer()->get('calendr.event_manager');
        $day = new Day(new \DateTimeImmutable('2025-11-03'));

        // The month-long event, the event of the day and the reminder.
        $this->assertCount(3, $eventManager->find($day));
        $this->assertCount(2, $eventManager->find($day, ['providers' => 'events']));
        $this->assertSame([$reminder], $eventManager->find($day, ['providers' => Reminder::class])->all());
        $this->assertCount(7, $eventManager->find(new Month(new \DateTimeImmutable('2025-11-01'))));
    }

    public function testAPrivateServiceCanGiveTheQueryBuilder(): void
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $this->doctrine->getManager();
        foreach (['red', 'blue'] as $team) {
            $shift = new Shift();
            $shift->team = $team;
            $shift->at = new \DateTimeImmutable('2025-11-03 09:00');
            $entityManager->persist($shift);
        }
        $entityManager->flush();

        /** @var EventManager $eventManager */
        $eventManager = self::getContainer()->get('calendr.event_manager');
        $day = new Day(new \DateTimeImmutable('2025-11-03'));

        $this->assertFalse(self::$kernel->getContainer()->has(ShiftQueries::class));
        $this->assertCount(2, $eventManager->find($day, ['providers' => 'shifts']));
        $this->assertSame([$shift], $eventManager->find($day, ['providers' => 'shifts', 'team' => 'blue'])->all());
    }
}
