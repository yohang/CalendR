<?php

declare(strict_types=1);

namespace CalendR\Test\Event\Metadata;

use CalendR\Event\Event;
use CalendR\Event\Exception\InvalidEventBounds;
use CalendR\Event\Metadata\EventMetadataFactory;
use CalendR\Test\Fixtures\Event\ChildEvent;
use CalendR\Test\Fixtures\Event\DiscoverableEvent;
use CalendR\Test\Fixtures\Event\DuplicateBeginEvent;
use CalendR\Test\Fixtures\Event\EndOnlyEvent;
use CalendR\Test\Fixtures\Event\InstantEvent;
use CalendR\Test\Fixtures\Event\MethodEvent;
use CalendR\Test\Fixtures\Event\MethodWithArgumentEvent;
use CalendR\Test\Fixtures\Event\ParentEvent;
use CalendR\Test\Fixtures\Event\PropertyEvent;
use CalendR\Test\Fixtures\Event\ShadowingBeginEvent;
use CalendR\Test\Fixtures\Event\UnnamedDiscoverableEvent;
use PHPUnit\Framework\TestCase;

final class EventMetadataFactoryTest extends TestCase
{
    private EventMetadataFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new EventMetadataFactory();
    }

    public function testItFindsBoundsOnProperties(): void
    {
        $metadata = $this->factory->getMetadataFor(PropertyEvent::class);

        $this->assertSame(PropertyEvent::class, $metadata->class);
        $this->assertSame('begin', $metadata->getBeginProperty());
        $this->assertSame('end', $metadata->getEndProperty());
        $this->assertNull($metadata->asEvent);
    }

    public function testItFindsBoundsOnMethods(): void
    {
        $metadata = $this->factory->getMetadataFor(MethodEvent::class);

        $this->assertNull($metadata->getBeginProperty());
        $this->assertNull($metadata->getEndProperty());
        $this->assertSame('startsAt', $metadata->begin?->getName());
        $this->assertSame('endsAt', $metadata->end?->getName());
    }

    public function testTheEndIsOptional(): void
    {
        $metadata = $this->factory->getMetadataFor(InstantEvent::class);

        $this->assertSame('at', $metadata->getBeginProperty());
        $this->assertNull($metadata->end);
        $this->assertNull($metadata->getEndProperty());
    }

    public function testTheClosestDeclarationOfARedeclaredMemberWins(): void
    {
        $metadata = $this->factory->getMetadataFor(ChildEvent::class);

        $this->assertSame(ParentEvent::class, $metadata->begin?->class);
        $this->assertSame(ChildEvent::class, $metadata->end?->class);
    }

    public function testAClassWithoutAttributesHasNoBounds(): void
    {
        $metadata = $this->factory->getMetadataFor(Event::class);

        $this->assertNull($metadata->begin);
        $this->assertNull($metadata->end);
        $this->assertNull($metadata->getBeginProperty());
        $this->assertNull($metadata->getEndProperty());
        $this->assertNull($metadata->asEvent);
    }

    public function testClassesAreReadOnce(): void
    {
        $this->assertSame($this->factory->getMetadataFor(PropertyEvent::class), $this->factory->getMetadataFor(PropertyEvent::class));
        $this->assertNotSame($this->factory->getMetadataFor(PropertyEvent::class), $this->factory->getMetadataFor(InstantEvent::class));
    }

    public function testItReadsTheProviderNameAndTheOptions(): void
    {
        $metadata = $this->factory->getMetadataFor(DiscoverableEvent::class);

        $this->assertNotNull($metadata->asEvent);
        $this->assertSame('discoverable', $metadata->getProviderName());
        $this->assertSame('blue', $metadata->getOption('color'));
        $this->assertNull($metadata->getOption('unknown'));
        $this->assertSame('at', $metadata->getBeginProperty());
    }

    public function testTheProviderIsNamedAfterTheClassByDefault(): void
    {
        $metadata = $this->factory->getMetadataFor(UnnamedDiscoverableEvent::class);

        $this->assertNotNull($metadata->asEvent);
        $this->assertSame(UnnamedDiscoverableEvent::class, $metadata->getProviderName());
        $this->assertNull($metadata->getOption('color'));
        $this->assertNull($metadata->begin);
    }

    public function testAClassThatIsNotMarkedHasNoOptionAndItsNameAsProviderName(): void
    {
        $metadata = $this->factory->getMetadataFor(PropertyEvent::class);

        $this->assertSame(PropertyEvent::class, $metadata->getProviderName());
        $this->assertNull($metadata->getOption('color'));
    }

    public function testItRejectsSeveralBegins(): void
    {
        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('Class "CalendR\Test\Fixtures\Event\DuplicateBeginEvent" must have a single #[CalendR\Event\Attribute\EventBegin] attribute, found on: $begin, getBegin().');

        $this->factory->getMetadataFor(DuplicateBeginEvent::class);
    }

    public function testItRejectsAPrivateBeginInBothAClassAndItsParent(): void
    {
        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('Class "CalendR\Test\Fixtures\Event\ShadowingBeginEvent" must have a single #[CalendR\Event\Attribute\EventBegin] attribute, found on: CalendR\Test\Fixtures\Event\ShadowingBeginEvent::$begin, CalendR\Test\Fixtures\Event\ShadowedBeginEvent::$begin.');

        $this->factory->getMetadataFor(ShadowingBeginEvent::class);
    }

    public function testItRejectsAnEndWithoutBegin(): void
    {
        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('Class "CalendR\Test\Fixtures\Event\EndOnlyEvent" has no property or method with the #[CalendR\Event\Attribute\EventBegin] attribute.');

        $this->factory->getMetadataFor(EndOnlyEvent::class);
    }

    public function testItRejectsMethodsWithRequiredParameters(): void
    {
        $this->expectException(InvalidEventBounds::class);
        $this->expectExceptionMessage('Method "CalendR\Test\Fixtures\Event\MethodWithArgumentEvent::getBegin()" cannot give an event bound: it has required parameters.');

        $this->factory->getMetadataFor(MethodWithArgumentEvent::class);
    }
}
