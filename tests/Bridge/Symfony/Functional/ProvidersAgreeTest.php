<?php

declare(strict_types=1);

namespace CalendR\Test\Bridge\Symfony\Functional;

use App\Entity\Event;
use CalendR\Bridge\Doctrine\ORM\DoctrineEventProvider;
use CalendR\Event\EventMatcher;
use CalendR\Event\Provider\ArrayProvider;
use CalendR\Period\Day;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The SQL filter, the in-memory filter and the matcher must give the same answer on every boundary.
 */
final class ProvidersAgreeTest extends BaseTestCase
{
    private const EVENTS = [
        'ends at period begin' => ['2025-11-09 22:00', '2025-11-10 00:00', false],
        'ends just after period begin' => ['2025-11-09 22:00', '2025-11-10 00:00:01', true],
        'instant at period begin' => ['2025-11-10 00:00', '2025-11-10 00:00', true],
        'no end, at period begin' => ['2025-11-10 00:00', null, true],
        'same bounds as period' => ['2025-11-10 00:00', '2025-11-11 00:00', true],
        'inside' => ['2025-11-10 08:00', '2025-11-10 12:00', true],
        'instant inside' => ['2025-11-10 08:00', '2025-11-10 08:00', true],
        'no end, inside' => ['2025-11-10 08:00', null, true],
        'around' => ['2025-11-01 00:00', '2025-11-20 00:00', true],
        'begins just before period end' => ['2025-11-10 23:59:59', '2025-11-12 00:00', true],
        'begins at period end' => ['2025-11-11 00:00', '2025-11-12 00:00', false],
        'instant at period end' => ['2025-11-11 00:00', '2025-11-11 00:00', false],
        'no end, at period end' => ['2025-11-11 00:00', null, false],
        'no end, before period' => ['2025-11-09 12:00', null, false],
    ];

    public function testProvidersAndMatcherAgree(): void
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $entityManager->createQuery('DELETE FROM '.Event::class)->execute();

        $names = [];
        $events = [];
        $expected = [];
        $arrayProvider = new ArrayProvider();
        foreach (self::EVENTS as $name => [$begin, $end, $overlaps]) {
            $event = new Event();
            $event->begin = new \DateTimeImmutable($begin);
            $event->end = null === $end ? null : new \DateTimeImmutable($end);

            $entityManager->persist($event);
            $arrayProvider->add($event);
            $events[] = $event;
            $names[spl_object_id($event)] = $name;
            if ($overlaps) {
                $expected[] = $name;
            }
        }
        $entityManager->flush();

        $day = new Day(new \DateTimeImmutable('2025-11-10'));
        $matcher = new EventMatcher();
        $toNames = static function (array $events) use ($names): array {
            $found = array_map(static fn (Event $event): string => $names[spl_object_id($event)], $events);
            sort($found);

            return $found;
        };
        sort($expected);

        $this->assertSame(
            $expected,
            $toNames(array_filter($events, static fn (Event $event): bool => $matcher->overlaps($event, $day))),
            'Matcher',
        );
        $this->assertSame($expected, $toNames($arrayProvider->getEvents($day->getBegin(), $day->getEnd())), 'ArrayProvider');
        $this->assertSame(
            $expected,
            $toNames((new DoctrineEventProvider($entityManager, Event::class))->getEvents($day->getBegin(), $day->getEnd())),
            'DoctrineEventProvider',
        );
    }
}
