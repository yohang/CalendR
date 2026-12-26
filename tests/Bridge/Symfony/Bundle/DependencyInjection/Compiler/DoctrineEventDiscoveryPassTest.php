<?php

declare(strict_types=1);

namespace CalendR\Test\Bridge\Symfony\Bundle\DependencyInjection\Compiler;

use CalendR\Bridge\Doctrine\ORM\DoctrineEventClassLocator;
use CalendR\Bridge\Doctrine\ORM\DoctrineEventProvider;
use CalendR\Bridge\Doctrine\ORM\DoctrineProviderSource;
use CalendR\Bridge\Symfony\Bundle\DependencyInjection\Compiler\DoctrineEventDiscoveryPass;
use CalendR\Event\Attribute\AsEvent;
use CalendR\Event\Discovery\Psr6CacheEventClassLocator;
use CalendR\Event\EventManager;
use CalendR\Event\Metadata\EventMetadataFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

final class DoctrineEventDiscoveryPassTest extends TestCase
{
    public function testItDoesNothingWithoutDoctrine(): void
    {
        $container = new ContainerBuilder();
        $container->register(EventManager::class, EventManager::class);

        (new DoctrineEventDiscoveryPass())->process($container);

        $this->assertFalse($container->hasDefinition(DoctrineEventClassLocator::class));
        $this->assertFalse($container->hasDefinition(DoctrineProviderSource::class));
        $this->assertSame([], $container->getDefinition(EventManager::class)->getMethodCalls());
    }

    #[DataProvider('provideContainers')]
    public function testItRegistersTheProviderSource(?bool $debug, bool $hasCache, bool $cached): void
    {
        $container = new ContainerBuilder();
        $container->register(EventManager::class, EventManager::class);
        $container->register('doctrine', \stdClass::class);
        if ($hasCache) {
            $container->register('cache.system', \stdClass::class);
        }
        if (null !== $debug) {
            $container->setParameter('kernel.debug', $debug);
        }

        (new DoctrineEventDiscoveryPass())->process($container);

        $locator = $container->getDefinition(DoctrineEventClassLocator::class);
        $this->assertSame(DoctrineEventClassLocator::class, $locator->getClass());
        $this->assertEquals([new Reference('doctrine'), new Reference(EventMetadataFactory::class)], $locator->getArguments());

        $source = $container->getDefinition(DoctrineProviderSource::class);
        $this->assertSame(DoctrineProviderSource::class, $source->getClass());
        $this->assertEquals(
            [new Reference('doctrine'), new Reference(DoctrineEventClassLocator::class), new Reference(EventMetadataFactory::class)],
            \array_slice($source->getArguments(), 0, 3),
        );
        $this->assertEquals(
            [['addProviderSource', [new Reference(DoctrineProviderSource::class)]]],
            $container->getDefinition(EventManager::class)->getMethodCalls(),
        );

        $this->assertSame($cached, $container->hasDefinition(Psr6CacheEventClassLocator::class));
        if ($cached) {
            $cache = $container->getDefinition(Psr6CacheEventClassLocator::class);
            $this->assertSame(Psr6CacheEventClassLocator::class, $cache->getClass());
            $this->assertSame(DoctrineEventClassLocator::class, $cache->getDecoratedService()[0] ?? null);
            $this->assertEquals(
                [new Reference(Psr6CacheEventClassLocator::class.'.inner'), new Reference('cache.system')],
                $cache->getArguments(),
            );
        }
    }

    public static function provideContainers(): iterable
    {
        yield 'cached when not in debug' => [false, true, true];
        yield 'cached when debug is unknown' => [null, true, true];
        yield 'not cached in debug' => [true, true, false];
        yield 'not cached without cache pool' => [false, false, false];
    }

    public function testItCollectsTheServicesThatGiveQueryBuilders(): void
    {
        $container = new ContainerBuilder();
        $container->register(EventManager::class, EventManager::class);
        $container->register('doctrine', \stdClass::class);
        $container->register('unrelated', \stdClass::class);
        $container->register('tagged', \stdClass::class)->addTag(DoctrineEventDiscoveryPass::QUERY_BUILDER_TAG);
        $container->register('named', \stdClass::class);

        $options = [
            'service' => [DoctrineEventProvider::QUERY_BUILDER_METHOD => ['named', 'create']],
            'repository' => [DoctrineEventProvider::QUERY_BUILDER_METHOD => 'create'],
            'invalid' => [DoctrineEventProvider::QUERY_BUILDER_METHOD => [42]],
            'empty' => [DoctrineEventProvider::QUERY_BUILDER_METHOD => []],
            'none' => [],
        ];
        foreach ($options as $id => $option) {
            $definition = new ChildDefinition('');
            DoctrineEventDiscoveryPass::configureEvent($definition, new AsEvent(options: $option));
            $this->assertTrue($definition->hasTag('container.excluded'));
            // An abstract class can have the attribute.
            $container->register($id, \stdClass::class)->setTags($definition->getTags())->setAbstract('none' === $id);
        }

        (new DoctrineEventDiscoveryPass())->process($container);

        $locator = $container->getDefinition((string) $container->getDefinition(DoctrineProviderSource::class)->getArgument(3));
        $this->assertSame(['tagged', 'named'], array_keys($locator->getArgument(0)));
    }
}
