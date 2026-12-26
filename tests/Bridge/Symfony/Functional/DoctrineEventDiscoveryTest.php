<?php

declare(strict_types=1);

namespace CalendR\Test\Bridge\Symfony\Functional;

use App\Entity\Event;
use App\Entity\Reminder;
use CalendR\Bridge\Doctrine\ORM\DiscoveredEventProviders;
use CalendR\Bridge\Doctrine\ORM\DoctrineEventProvider;
use CalendR\Event\EventManager;
use CalendR\Period\Day;
use CalendR\Period\Month;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class DoctrineEventDiscoveryTest extends BaseTestCase
{
    public function testEntitiesWithTheAttributeAreProviders(): void
    {
        $providers = iterator_to_array(new DiscoveredEventProviders(self::getContainer()->get('doctrine')));

        // Meeting has no #[AsEvent] attribute.
        $this->assertSame(['events', Reminder::class], array_keys($providers));
        $this->assertContainsOnlyInstancesOf(DoctrineEventProvider::class, $providers);
        $this->assertCount(6, $providers['events']->getEvents(new \DateTimeImmutable('2024-11-01'), new \DateTimeImmutable('2026-12-01')));
    }

    public function testTheEventManagerFindsTheirEvents(): void
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get('doctrine')->getManager();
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

    public function testDiscoveredClassesAreCached(): void
    {
        /** @var ManagerRegistry $doctrine */
        $doctrine = self::getContainer()->get('doctrine');
        $cache = new ArrayAdapter();

        // With a cold cache, the entities are searched for, and all of them are returned.
        $this->assertSame(['events', Reminder::class], array_keys(iterator_to_array(new DiscoveredEventProviders($doctrine, $cache))));

        $item = $cache->getItem('calendr.doctrine.event_classes');
        $this->assertTrue($item->isHit());
        $this->assertSame(['events' => ['default', Event::class], Reminder::class => ['default', Reminder::class]], $item->get());

        // With a warm cache, the entities are not searched for again.
        $registry = $this->createMock(ManagerRegistry::class);
        $registry->expects($this->never())->method('getManagerNames');
        $registry->expects($this->exactly(2))->method('getManager')->with('default')->willReturn($doctrine->getManager());

        $providers = iterator_to_array(new DiscoveredEventProviders($registry, $cache));

        $this->assertSame(['events', Reminder::class], array_keys($providers));
        $this->assertCount(6, $providers['events']->getEvents(new \DateTimeImmutable('2024-11-01'), new \DateTimeImmutable('2026-12-01')));
    }

    public function testManagersThatAreNotEntityManagersAreIgnored(): void
    {
        $registry = $this->createMock(ManagerRegistry::class);
        $registry->method('getManagerNames')->willReturn(['documents' => 'doctrine_mongodb.odm.default_document_manager']);
        $registry->expects($this->once())->method('getManager')->with('documents')->willReturn($this->createMock(ObjectManager::class));

        $this->assertSame([], iterator_to_array(new DiscoveredEventProviders($registry)));
    }

    public function testEntityManagersAreSearchedAfterOtherManagers(): void
    {
        /** @var ManagerRegistry $doctrine */
        $doctrine = self::getContainer()->get('doctrine');
        $registry = $this->createMock(ManagerRegistry::class);
        $registry->method('getManagerNames')->willReturn(['documents' => 'doctrine_mongodb.odm.default_document_manager', 'default' => 'doctrine.orm.default_entity_manager']);
        $registry->method('getManager')->willReturnMap([
            ['documents', $this->createMock(ObjectManager::class)],
            ['default', $doctrine->getManager()],
        ]);

        $this->assertSame(['events', Reminder::class], array_keys(iterator_to_array(new DiscoveredEventProviders($registry))));
    }
}
