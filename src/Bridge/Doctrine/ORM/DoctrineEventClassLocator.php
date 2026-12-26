<?php

declare(strict_types=1);

namespace CalendR\Bridge\Doctrine\ORM;

use CalendR\Event\Discovery\EventClassLocatorInterface;
use CalendR\Event\Metadata\EventMetadataFactory;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Finds the entities that have the #[AsEvent] attribute.
 */
final readonly class DoctrineEventClassLocator implements EventClassLocatorInterface
{
    public function __construct(
        private ManagerRegistry $registry,
        private EventMetadataFactory $metadataFactory = new EventMetadataFactory(),
    ) {
    }

    #[\Override]
    public function getEventClasses(): array
    {
        $classes = [];
        foreach (array_keys($this->registry->getManagerNames()) as $managerName) {
            foreach ($this->registry->getManager($managerName)->getMetadataFactory()->getAllMetadata() as $metadata) {
                if (null !== $this->metadataFactory->getMetadataFor($metadata->getName())->asEvent) {
                    $classes[] = $metadata->getName();
                }
            }
        }

        // A class can be mapped by several entity managers.
        return array_values(array_unique($classes));
    }
}
