<?php

declare(strict_types=1);

namespace CalendR\Test\Event\Discovery;

use CalendR\Event\Discovery\EventClassLocatorInterface;
use CalendR\Event\Discovery\Psr6CacheEventClassLocator;
use CalendR\Event\Event;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class Psr6CacheEventClassLocatorTest extends TestCase
{
    public function testItAsksTheLocatorOnce(): void
    {
        $locator = $this->createMock(EventClassLocatorInterface::class);
        $locator->expects($this->once())->method('getEventClasses')->willReturn([Event::class, \stdClass::class]);
        $cache = new ArrayAdapter();

        // With a cold cache, the classes come from the locator, all of them.
        $this->assertSame([Event::class, \stdClass::class], (new Psr6CacheEventClassLocator($locator, $cache))->getEventClasses());

        $item = $cache->getItem('calendr.event_classes');
        $this->assertTrue($item->isHit());
        $this->assertSame([Event::class, \stdClass::class], $item->get());

        // With a warm cache, the locator is not asked again.
        $this->assertSame([Event::class, \stdClass::class], (new Psr6CacheEventClassLocator($locator, $cache))->getEventClasses());
    }

    public function testTheCacheKeyCanBeChanged(): void
    {
        $locator = $this->createStub(EventClassLocatorInterface::class);
        $locator->method('getEventClasses')->willReturn([Event::class]);
        $cache = new ArrayAdapter();

        (new Psr6CacheEventClassLocator($locator, $cache, 'my_key'))->getEventClasses();

        $this->assertTrue($cache->getItem('my_key')->isHit());
        $this->assertFalse($cache->getItem('calendr.event_classes')->isHit());
    }
}
