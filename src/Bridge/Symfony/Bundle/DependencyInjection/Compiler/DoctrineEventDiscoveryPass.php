<?php

declare(strict_types=1);

namespace CalendR\Bridge\Symfony\Bundle\DependencyInjection\Compiler;

use CalendR\Bridge\Doctrine\ORM\DoctrineEventClassLocator;
use CalendR\Bridge\Doctrine\ORM\DoctrineProviderSource;
use CalendR\Event\Discovery\Psr6CacheEventClassLocator;
use CalendR\Event\EventManager;
use CalendR\Event\Metadata\EventMetadataFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * When Doctrine ORM is there, makes the entities that have the #[AsEvent] attribute event providers.
 */
final class DoctrineEventDiscoveryPass implements CompilerPassInterface
{
    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        if (!$container->has('doctrine') || !interface_exists(EntityManagerInterface::class)) {
            return;
        }

        $doctrine = new Reference('doctrine');
        $metadataFactory = new Reference(EventMetadataFactory::class);

        $container
            ->register(DoctrineEventClassLocator::class, DoctrineEventClassLocator::class)
            ->setArguments([$doctrine, $metadataFactory]);

        // The located classes are cached, except in debug mode where the attributes can change at any time.
        $debug = $container->hasParameter('kernel.debug') && true === $container->getParameter('kernel.debug');
        if (!$debug && $container->has('cache.system')) {
            $container
                ->register(Psr6CacheEventClassLocator::class, Psr6CacheEventClassLocator::class)
                ->setDecoratedService(DoctrineEventClassLocator::class)
                ->setArguments([new Reference(Psr6CacheEventClassLocator::class.'.inner'), new Reference('cache.system')]);
        }

        $container
            ->register(DoctrineProviderSource::class, DoctrineProviderSource::class)
            ->setArguments([$doctrine, new Reference(DoctrineEventClassLocator::class), $metadataFactory]);

        $container
            ->getDefinition(EventManager::class)
            ->addMethodCall('addProviderSource', [new Reference(DoctrineProviderSource::class)]);
    }
}
