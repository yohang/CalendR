<?php

declare(strict_types=1);

namespace CalendR\Bridge\Symfony\Bundle\DependencyInjection\Compiler;

use CalendR\Bridge\Doctrine\ORM\DiscoveredEventProviders;
use CalendR\Event\EventManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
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

        $arguments = [new Reference('doctrine')];

        // The discovered classes are cached, except in debug mode where the attributes can change at any time.
        $debug = $container->hasParameter('kernel.debug') && true === $container->getParameter('kernel.debug');
        if (!$debug && $container->has('cache.system')) {
            $arguments[] = new Reference('cache.system');
        }

        $container->setDefinition(DiscoveredEventProviders::class, new Definition(DiscoveredEventProviders::class, $arguments));
        $container
            ->getDefinition(EventManager::class)
            ->addMethodCall('addProviders', [new Reference(DiscoveredEventProviders::class)]);
    }
}
