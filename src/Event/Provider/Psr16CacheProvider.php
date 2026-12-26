<?php

declare(strict_types=1);

namespace CalendR\Event\Provider;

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

        // A single read: an entry can expire between has() and get().
        /** @psalm-suppress MixedAssignment The cache can hold anything */
        $cached = $this->cache->get($cacheKey);
        if (\is_array($cached)) {
            /** @var array<object> $cached */
            return $cached;
        }

        $events = $this->provider->getEvents($begin, $end, $options);
        $this->cache->set($cacheKey, $events, $this->lifetime);

        return $events;
    }
}
