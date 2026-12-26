<?php

declare(strict_types=1);

namespace CalendR\Test\Event;

use CalendR\Event\Event;
use CalendR\Event\Exception\InvalidEvent;
use PHPUnit\Framework\TestCase;

final class EventTest extends TestCase
{
    public function testItValidatesInput(): void
    {
        $this->expectException(InvalidEvent::class);
        $this->expectExceptionMessage('Events usually start before they end');

        new Event(new \DateTimeImmutable('now'), new \DateTimeImmutable('-1 day'));
    }

    public function testItCreatesEvent(): void
    {
        $start = new \DateTime('2024-01-01 10:00:00');
        $end = new \DateTime('2024-01-01 12:00:00');

        $event = new Event($start, $end);

        $this->assertEquals(new \DateTimeImmutable('2024-01-01 10:00:00'), $event->getBegin());
        $this->assertEquals(new \DateTimeImmutable('2024-01-01 12:00:00'), $event->getEnd());
    }

    public function testItAcceptsAnEndEqualToItsBegin(): void
    {
        $date = new \DateTimeImmutable('2024-01-01 10:00:00');
        $event = new Event($date, $date);

        $this->assertEquals($date, $event->getBegin());
        $this->assertEquals($date, $event->getEnd());
    }

    public function testItCreatesAnInstant(): void
    {
        $event = new Event(new \DateTimeImmutable('2024-01-01 10:00:00'));

        $this->assertEquals(new \DateTimeImmutable('2024-01-01 10:00:00'), $event->getBegin());
        $this->assertNull($event->getEnd());
    }
}
