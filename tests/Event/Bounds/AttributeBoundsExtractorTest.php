<?php

declare(strict_types=1);

namespace CalendR\Test\Event\Bounds;

use CalendR\Event\Bounds\AttributeBoundsExtractor;
use CalendR\Event\Event;
use CalendR\Event\Exception\InvalidEventBounds;
use CalendR\Test\Fixtures\Event\ChildEvent;
use CalendR\Test\Fixtures\Event\DuplicateBeginEvent;
use CalendR\Test\Fixtures\Event\HookedEvent;
use CalendR\Test\Fixtures\Event\InstantEvent;
use CalendR\Test\Fixtures\Event\InvalidEndEvent;
use CalendR\Test\Fixtures\Event\MethodEvent;
use CalendR\Test\Fixtures\Event\OverridingMethodEvent;
use CalendR\Test\Fixtures\Event\ParentEvent;
use CalendR\Test\Fixtures\Event\PrivatePropertyEvent;
use CalendR\Test\Fixtures\Event\PropertyEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;

final class AttributeBoundsExtractorTest extends TestCase
{
    private AttributeBoundsExtractor $extractor;

    protected function setUp(): void
    {
        $this->extractor = new AttributeBoundsExtractor();
    }

    #[DataProvider('provideEvents')]
    public function testItReadsBounds(object $event, string $expectedBegin, string $expectedEnd): void
    {
        $this->assertTrue($this->extractor->supports($event));
        $this->assertEquals(new \DateTimeImmutable($expectedBegin), $this->extractor->getBegin($event));
        $this->assertEquals(new \DateTimeImmutable($expectedEnd), $this->extractor->getEnd($event));
    }

    public static function provideEvents(): iterable
    {
        $begin = new \DateTimeImmutable('2025-11-02 08:00');
        $end = new \DateTimeImmutable('2025-11-02 12:00');

        yield 'public promoted properties' => [new PropertyEvent($begin, $end), '2025-11-02 08:00', '2025-11-02 12:00'];
        yield 'mutable dates' => [new PropertyEvent(new \DateTime('2025-11-02 08:00'), new \DateTime('2025-11-02 12:00')), '2025-11-02 08:00', '2025-11-02 12:00'];
        yield 'private properties' => [new PrivatePropertyEvent($begin, $end), '2025-11-02 08:00', '2025-11-02 12:00'];
        yield 'public and private methods' => [new MethodEvent($begin, 90), '2025-11-02 08:00', '2025-11-02 09:30'];
        yield 'null end' => [new PropertyEvent($begin), '2025-11-02 08:00', '2025-11-02 08:00'];
        yield 'no end attribute' => [new InstantEvent($begin), '2025-11-02 08:00', '2025-11-02 08:00'];
        yield 'properties of the parent class' => [new ParentEvent($begin, $end), '2025-11-02 08:00', '2025-11-02 12:00'];
        yield 'private property of the parent class, redeclared property' => [new ChildEvent($begin, $end), '2025-11-02 08:00', '2025-11-02 12:00'];
        yield 'method overridden without attribute' => [new OverridingMethodEvent(), '2025-01-01 12:00', '2025-01-02 00:00'];
    }

    #[RequiresPhp('>= 8.4')]
    public function testItReadsHookedAndVirtualProperties(): void
    {
        $event = new HookedEvent(new \DateTimeImmutable('2025-11-02'));

        $this->assertTrue($this->extractor->supports($event));
        $this->assertEquals(new \DateTimeImmutable('2025-11-02 08:00'), $this->extractor->getBegin($event));
        $this->assertEquals(new \DateTimeImmutable('2025-11-02 09:00'), $this->extractor->getEnd($event));
    }

    public function testItDoesNotSupportClassesWithoutAttributes(): void
    {
        $this->assertFalse($this->extractor->supports(new Event(new \DateTimeImmutable('2025-11-02'))));
    }

    public function testItCannotReadTheBeginOfAnUnsupportedObject(): void
    {
        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('Unable to read the begin and the end of "stdClass"');

        $this->extractor->getBegin(new \stdClass());
    }

    public function testItCannotReadTheEndOfAnUnsupportedObject(): void
    {
        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('Unable to read the begin and the end of "stdClass"');

        $this->extractor->getEnd(new \stdClass());
    }

    public function testItFailsOnInvalidAttributes(): void
    {
        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('must have a single #[CalendR\Event\Attribute\EventBegin] attribute');

        $this->extractor->supports(new DuplicateBeginEvent());
    }

    #[DataProvider('provideInvalidBegins')]
    public function testItRejectsABeginThatIsNotADate(mixed $begin, string $type): void
    {
        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage(\sprintf('The begin of an event must be a "DateTimeInterface", "%s" given by "CalendR\Test\Fixtures\Event\InstantEvent".', $type));

        $this->extractor->getBegin(new InstantEvent($begin));
    }

    public static function provideInvalidBegins(): iterable
    {
        yield 'null' => [null, 'null'];
        yield 'string' => ['2025-11-02', 'string'];
    }

    public function testItRejectsAnEndThatIsNotADate(): void
    {
        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('The end of an event must be a "DateTimeInterface", "string" given by "CalendR\Test\Fixtures\Event\InvalidEndEvent".');

        $this->extractor->getEnd(new InvalidEndEvent(new \DateTimeImmutable('2025-11-02'), '2025-11-03'));
    }
}
