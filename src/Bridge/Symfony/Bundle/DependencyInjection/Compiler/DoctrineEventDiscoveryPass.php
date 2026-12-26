<?php

declare(strict_types=1);

namespace CalendR\Bridge\Symfony\Bundle\DependencyInjection\Compiler;

use CalendR\Bridge\Doctrine\ORM\DoctrineEventClassLocator;
use CalendR\Bridge\Doctrine\ORM\DoctrineEventProvider;
use CalendR\Bridge\Doctrine\ORM\DoctrineProviderSource;
use CalendR\Event\Attribute\AsEvent;
use CalendR\Event\Discovery\Psr6CacheEventClassLocator;
use CalendR\Event\EventManager;
use CalendR\Event\Metadata\EventMetadataFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * When Doctrine ORM is there, makes the entities that have the #[AsEvent] attribute event providers.
 */
final class DoctrineEventDiscoveryPass implements CompilerPassInterface
{
    /**
     * For the services that create query builders, when the container does not know the entity that names them.
     */
    public const QUERY_BUILDER_TAG = 'calendr.event_query_builder';

    /**
     * The classes of the application that have the #[AsEvent] attribute: they are not services.
     */
    private const EVENT_RESOURCE_TAG = 'calendr.event';

    /**
     * Remembers the service named by #[AsEvent]: it can be private, the container removes it if nothing refers to it.
     */
    public static function configureEvent(ChildDefinition $definition, AsEvent $event): void
    {
        $method = $event->options[DoctrineEventProvider::QUERY_BUILDER_METHOD] ?? null;
        $service = \is_array($method) ? $method[0] ?? null : null;

        $definition->addResourceTag(self::EVENT_RESOURCE_TAG, \is_string($service) ? ['query_builder_service' => $service] : []);
    }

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
            ->setArguments([$doctrine, new Reference(DoctrineEventClassLocator::class), $metadataFactory, $this->registerQueryBuilderServices($container)]);

        $container
            ->getDefinition(EventManager::class)
            ->addMethodCall('addProviderSource', [new Reference(DoctrineProviderSource::class)]);
    }

    private function registerQueryBuilderServices(ContainerBuilder $container): Reference
    {
        $services = [];
        foreach (array_keys($container->findTaggedServiceIds(self::QUERY_BUILDER_TAG)) as $id) {
            $services[$id] = new Reference($id);
        }

        foreach ($container->findTaggedResourceIds(self::EVENT_RESOURCE_TAG, false) as $tags) {
            /** @var string|null $id */
            $id = $tags[0]['query_builder_service'] ?? null;
            if (null !== $id) {
                $services[$id] = new Reference($id);
            }
        }

        return ServiceLocatorTagPass::register($container, $services);
    }
}
