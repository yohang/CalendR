<?php

declare(strict_types=1);

namespace CalendR\Test\Event\Bounds;

use CalendR\Event\Bounds\InterfaceBoundsExtractor;
use CalendR\Event\Event;
use CalendR\Event\Exception\InvalidEventBounds;
use CalendR\Test\Fixtures\Event\PropertyEvent;
use PHPUnit\Framework\TestCase;

final class InterfaceBoundsExtractorTest extends TestCase
{
    private InterfaceBoundsExtractor $extractor;

    protected function setUp(): void
    {
        $this->extractor = new InterfaceBoundsExtractor();
    }

    public function testItReadsBounds(): void
    {
        $event = new Event(new \DateTimeImmutable('2025-11-02 08:00'), new \DateTimeImmutable('2025-11-02 12:00'));

        $this->assertTrue($this->extractor->supports($event));
        $this->assertSame($event->getBegin(), $this->extractor->getBegin($event));
        $this->assertSame($event->getEnd(), $this->extractor->getEnd($event));
    }

    public function testTheEndOfAnEventWithoutEndIsItsBegin(): void
    {
        $event = new Event(new \DateTimeImmutable('2025-11-02 08:00'));

        $this->assertSame($event->getBegin(), $this->extractor->getEnd($event));
    }

    public function testItOnlySupportsTheInterface(): void
    {
        $this->assertFalse($this->extractor->supports(new PropertyEvent(new \DateTimeImmutable('2025-11-02'))));
    }

    public function testItCannotReadTheBeginOfAnUnsupportedObject(): void
    {
        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('Unable to read the begin and the end of "stdClass": implement "CalendR\Event\EventInterface", add a #[CalendR\Event\Attribute\EventBegin] attribute, or register an extractor that supports it.');

        $this->extractor->getBegin(new \stdClass());
    }

    public function testItCannotReadTheEndOfAnUnsupportedObject(): void
    {
        $this->expectException(InvalidEventBounds::class);

        $this->extractor->getEnd(new \stdClass());
    }
}
