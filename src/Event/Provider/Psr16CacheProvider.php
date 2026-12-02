<?php

declare(strict_types=1);

namespace CalendR\Event\Provider;

use CalendR\Event\EventInterface;
use Psr\SimpleCache\CacheInterface;

final readonly class Psr16CacheProvider implements ProviderInterface
{
    public function __construct(
        private CacheInterface $cache,
        private ProviderInterface $provider,
        private int $lifetime,
        private ?string $namespace = null,
    ) {
    }

    #[\Override]
    public function getEvents(\DateTimeInterface $begin, \DateTimeInterface $end, array $options = []): array
    {
        /** @psalm-suppress WeakHash Not used for security, only to build a cache key */
        $cacheKey = md5(serialize([$begin, $end, $options]));

        if (null !== $this->namespace) {
            $cacheKey = $this->namespace.'.'.$cacheKey;
        }

        if ($this->cache->has($cacheKey)) {
            /** @var list<EventInterface> $result */
            $result = $this->cache->get($cacheKey);

            return $result;
        }

        $events = $this->provider->getEvents($begin, $end, $options);
        $this->cache->set($cacheKey, $events, $this->lifetime);

        return $events;
    }
}
