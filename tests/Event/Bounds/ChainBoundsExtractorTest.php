<?php

declare(strict_types=1);

namespace CalendR\Test\Event\Bounds;

use CalendR\Event\Bounds\CallbackBoundsExtractor;
use CalendR\Event\Bounds\ChainBoundsExtractor;
use CalendR\Event\Event;
use CalendR\Event\Exception\InvalidEventBounds;
use CalendR\Test\Fixtures\Event\PropertyEvent;
use PHPUnit\Framework\TestCase;

final class ChainBoundsExtractorTest extends TestCase
{
    public function testTheDefaultChainSupportsTheInterfaceAndTheAttributes(): void
    {
        $extractor = ChainBoundsExtractor::createDefault();
        $begin = new \DateTimeImmutable('2025-11-02 08:00');
        $end = new \DateTimeImmutable('2025-11-02 12:00');

        foreach ([new Event($begin, $end), new PropertyEvent($begin, $end)] as $event) {
            $this->assertTrue($extractor->supports($event));
            $this->assertEquals($begin, $extractor->getBegin($event));
            $this->assertEquals($end, $extractor->getEnd($event));
        }

        $this->assertFalse($extractor->supports(new \stdClass()));
    }

    public function testTheFirstExtractorThatSupportsTheEventIsUsed(): void
    {
        $first = new \DateTimeImmutable('2025-01-01');
        $second = new \DateTimeImmutable('2025-02-02');

        $extractor = new ChainBoundsExtractor((static function () use ($first, $second): \Generator {
            yield 'a' => new CallbackBoundsExtractor(static fn (): mixed => $first, class: \ArrayObject::class);
            yield 'a' => new CallbackBoundsExtractor(static fn (): mixed => $second);
            yield 'b' => new CallbackBoundsExtractor(static fn (): mixed => null);
        })());

        $this->assertSame($first, $extractor->getBegin(new \ArrayObject()));
        $this->assertSame($first, $extractor->getEnd(new \ArrayObject()));
        $this->assertSame($second, $extractor->getBegin(new \stdClass()));
        $this->assertSame($second, $extractor->getEnd(new \stdClass()));
    }

    public function testItCannotReadTheBeginOfAnUnsupportedObject(): void
    {
        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('Unable to read the begin and the end of "stdClass"');

        ChainBoundsExtractor::createDefault()->getBegin(new \stdClass());
    }

    public function testItCannotReadTheEndOfAnUnsupportedObject(): void
    {
        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('Unable to read the begin and the end of "stdClass"');

        (new ChainBoundsExtractor([]))->getEnd(new \stdClass());
    }
}
