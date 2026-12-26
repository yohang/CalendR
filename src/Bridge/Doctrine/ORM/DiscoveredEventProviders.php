<?php

declare(strict_types=1);

namespace CalendR\Bridge\Doctrine\ORM;

use CalendR\Event\Attribute\AsEvent;
use CalendR\Event\Provider\ProviderInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Cache\CacheItemPoolInterface;

/**
 * The providers of all the entities that have the #[AsEvent] attribute, by provider name.
 *
 * To be given to EventManager::addProviders(): the entities are only searched for when it is iterated.
 *
 * @implements \IteratorAggregate<string, ProviderInterface>
 */
final readonly class DiscoveredEventProviders implements \IteratorAggregate
{
    private const CACHE_KEY = 'calendr.doctrine.event_classes';

    /**
     * @param CacheItemPoolInterface|null $cache remembers the discovered classes: do not use it while they can change
     */
    public function __construct(
        private ManagerRegistry $registry,
        private ?CacheItemPoolInterface $cache = null,
    ) {
    }

    #[\Override]
    public function getIterator(): \Generator
    {
        foreach ($this->getEventClasses() as $name => [$managerName, $class]) {
            $manager = $this->registry->getManager($managerName);
            \assert($manager instanceof EntityManagerInterface);

            yield $name => new DoctrineEventProvider($manager, $class);
        }
    }

    /**
     * @return array<string, array{string, class-string}> provider name => [manager name, entity class]
     */
    private function getEventClasses(): array
    {
        if (null === $this->cache) {
            return $this->findEventClasses();
        }

        $item = $this->cache->getItem(self::CACHE_KEY);
        if ($item->isHit()) {
            /** @var array<string, array{string, class-string}> */
            return $item->get();
        }

        $classes = $this->findEventClasses();
        $this->cache->save($item->set($classes));

        return $classes;
    }

    /**
     * @return array<string, array{string, class-string}>
     */
    private function findEventClasses(): array
    {
        $classes = [];
        foreach (array_keys($this->registry->getManagerNames()) as $managerName) {
            $manager = $this->registry->getManager($managerName);
            if (!$manager instanceof EntityManagerInterface) {
                continue;
            }

            foreach ($manager->getMetadataFactory()->getAllMetadata() as $metadata) {
                $class = $metadata->getName();
                $attribute = (new \ReflectionClass($class))->getAttributes(AsEvent::class)[0] ?? null;
                if (null !== $attribute) {
                    $classes[$attribute->newInstance()->provider ?? $class] = [$managerName, $class];
                }
            }
        }

        return $classes;
    }
}
