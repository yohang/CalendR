<?php

declare(strict_types=1);

namespace CalendR\Test\Bridge\Symfony\Bundle\DependencyInjection\Compiler;

use CalendR\Bridge\Doctrine\ORM\DoctrineEventClassLocator;
use CalendR\Bridge\Doctrine\ORM\DoctrineProviderSource;
use CalendR\Bridge\Symfony\Bundle\DependencyInjection\Compiler\DoctrineEventDiscoveryPass;
use CalendR\Event\Discovery\Psr6CacheEventClassLocator;
use CalendR\Event\EventManager;
use CalendR\Event\Metadata\EventMetadataFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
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
            $source->getArguments(),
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
}
