<?php

declare(strict_types=1);

namespace CalendR\Test\Bridge\Symfony\Bundle\DependencyInjection\Compiler;

use CalendR\Bridge\Doctrine\ORM\DiscoveredEventProviders;
use CalendR\Bridge\Symfony\Bundle\DependencyInjection\Compiler\DoctrineEventDiscoveryPass;
use CalendR\Event\EventManager;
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

        $this->assertFalse($container->hasDefinition(DiscoveredEventProviders::class));
        $this->assertSame([], $container->getDefinition(EventManager::class)->getMethodCalls());
    }

    /**
     * @param list<Reference> $expectedArguments
     */
    #[DataProvider('provideContainers')]
    public function testItRegistersTheDiscoveredProviders(?bool $debug, bool $hasCache, array $expectedArguments): void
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

        $definition = $container->getDefinition(DiscoveredEventProviders::class);
        $this->assertSame(DiscoveredEventProviders::class, $definition->getClass());
        $this->assertEquals($expectedArguments, $definition->getArguments());
        $this->assertEquals(
            [['addProviders', [new Reference(DiscoveredEventProviders::class)]]],
            $container->getDefinition(EventManager::class)->getMethodCalls(),
        );
    }

    public static function provideContainers(): iterable
    {
        yield 'cached when not in debug' => [false, true, [new Reference('doctrine'), new Reference('cache.system')]];
        yield 'cached when debug is unknown' => [null, true, [new Reference('doctrine'), new Reference('cache.system')]];
        yield 'not cached in debug' => [true, true, [new Reference('doctrine')]];
        yield 'not cached without cache pool' => [false, false, [new Reference('doctrine')]];
    }
}
