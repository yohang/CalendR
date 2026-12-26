<?php

declare(strict_types=1);

namespace CalendR\Bridge\Doctrine\ORM;

use CalendR\Event\Discovery\EventClassLocatorInterface;
use CalendR\Event\Metadata\EventMetadataFactory;
use CalendR\Event\Provider\ProviderSourceInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Container\ContainerInterface;

/**
 * A DoctrineEventProvider for each of the located event classes, named after #[AsEvent].
 */
final readonly class DoctrineProviderSource implements ProviderSourceInterface
{
    /**
     * @param ContainerInterface|null $services the services named by the "query_builder_method" option of #[AsEvent]
     */
    public function __construct(
        private ManagerRegistry $registry,
        private EventClassLocatorInterface $locator,
        private EventMetadataFactory $metadataFactory = new EventMetadataFactory(),
        private ?ContainerInterface $services = null,
    ) {
    }

    #[\Override]
    public function getProviders(): iterable
    {
        foreach ($this->locator->getEventClasses() as $class) {
            $manager = $this->registry->getManagerForClass($class);
            \assert($manager instanceof EntityManagerInterface, 'Located event classes are ORM entities');

            $name = $this->metadataFactory->getMetadataFor($class)->getProviderName();

            yield $name => new DoctrineEventProvider($manager, $class, metadataFactory: $this->metadataFactory, services: $this->services);
        }
    }
}
