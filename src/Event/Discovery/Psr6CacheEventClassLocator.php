<?php

declare(strict_types=1);

namespace CalendR\Event\Discovery;

use Psr\Cache\CacheItemPoolInterface;

/**
 * Remembers the classes found by another locator. Do not use it while the classes can change.
 */
final readonly class Psr6CacheEventClassLocator implements EventClassLocatorInterface
{
    public function __construct(
        private EventClassLocatorInterface $locator,
        private CacheItemPoolInterface $cache,
        private string $cacheKey = 'calendr.event_classes',
    ) {
    }

    #[\Override]
    public function getEventClasses(): array
    {
        $item = $this->cache->getItem($this->cacheKey);
        if ($item->isHit()) {
            /** @var list<class-string> */
            return $item->get();
        }

        $classes = $this->locator->getEventClasses();
        $this->cache->save($item->set($classes));

        return $classes;
    }
}
