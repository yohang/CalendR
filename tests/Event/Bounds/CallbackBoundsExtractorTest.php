<?php

declare(strict_types=1);

namespace CalendR\Test\Event\Bounds;

use CalendR\Event\Bounds\CallbackBoundsExtractor;
use CalendR\Event\Exception\InvalidEventBounds;
use PHPUnit\Framework\TestCase;

final class CallbackBoundsExtractorTest extends TestCase
{
    public function testItReadsBounds(): void
    {
        $extractor = new CallbackBoundsExtractor(
            static fn (object $event): mixed => $event->from,
            static fn (object $event): mixed => $event->to,
        );
        $event = self::event('2025-11-02 08:00', '2025-11-02 12:00');

        $this->assertTrue($extractor->supports($event));
        $this->assertSame($event->from, $extractor->getBegin($event));
        $this->assertSame($event->to, $extractor->getEnd($event));
    }

    public function testEventsAreInstantsWithoutEndCallback(): void
    {
        $extractor = new CallbackBoundsExtractor(static fn (object $event): mixed => $event->from);
        $event = self::event('2025-11-02 08:00', '2025-11-02 12:00');

        $this->assertSame($event->from, $extractor->getEnd($event));
    }

    public function testTheEndOfAnEventWithoutEndIsItsBegin(): void
    {
        $extractor = new CallbackBoundsExtractor(
            static fn (object $event): mixed => $event->from,
            static fn (object $event): mixed => $event->to,
        );
        $event = self::event('2025-11-02 08:00', null);

        $this->assertSame($event->from, $extractor->getEnd($event));
    }

    public function testItCanBeLimitedToAClass(): void
    {
        $extractor = new CallbackBoundsExtractor(static fn (object $event): mixed => $event->from, class: \stdClass::class);

        $this->assertTrue($extractor->supports(new \stdClass()));
        $this->assertFalse($extractor->supports(new \ArrayObject()));

        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('Unable to read the begin and the end of "ArrayObject"');

        $extractor->getEnd(new \ArrayObject());
    }

    public function testItRejectsABeginThatIsNotADate(): void
    {
        $extractor = new CallbackBoundsExtractor(static fn (object $event): mixed => null);

        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('The begin of an event must be a "DateTimeInterface", "null" given by "stdClass".');

        $extractor->getBegin(new \stdClass());
    }

    public function testItRejectsAnEndThatIsNotADate(): void
    {
        $extractor = new CallbackBoundsExtractor(
            static fn (object $event): mixed => new \DateTimeImmutable('2025-11-02'),
            static fn (object $event): mixed => 42,
        );

        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('The end of an event must be a "DateTimeInterface", "int" given by "stdClass".');

        $extractor->getEnd(new \stdClass());
    }

    private static function event(string $from, ?string $to): \stdClass
    {
        $event = new \stdClass();
        $event->from = new \DateTimeImmutable($from);
        $event->to = null === $to ? null : new \DateTimeImmutable($to);

        return $event;
    }
}
