<?php

declare(strict_types=1);

namespace CalendR\Test\Bridge\Symfony\Bundle;

use CalendR\Bridge\Symfony\Bundle\CalendRBundle;
use CalendR\Bridge\Symfony\Bundle\DependencyInjection\Compiler\DoctrineEventDiscoveryPass;
use CalendR\Bridge\Symfony\Bundle\DependencyInjection\Compiler\EventProviderPass;
use CalendR\DayOfWeek;
use CalendR\Event\Attribute\AsEvent;
use CalendR\Event\Provider\ProviderInterface;
use CalendR\Period\PeriodFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class CalendRBundleTest extends TestCase
{
    public function testBuild(): void
    {
        $container = $this
            ->getMockBuilder(ContainerBuilder::class)
            ->onlyMethods(['addCompilerPass', 'registerForAutoconfiguration'])
            ->getMock();

        $passes = [];
        $container
            ->expects($this->exactly(2))
            ->method('addCompilerPass')
            ->willReturnCallback(static function (object $pass) use (&$passes, $container): ContainerBuilder {
                $passes[] = $pass::class;

                return $container;
            });

        $providerChildDefinition = $this->createMock(ChildDefinition::class);
        $providerChildDefinition->expects($this->once())->method('addTag')->with('calendr.event_provider');
        $container->expects($this->once())->method('registerForAutoconfiguration')->with(ProviderInterface::class)->willReturn($providerChildDefinition);

        $bundle = new CalendRBundle();
        $bundle->build($container);

        $this->assertSame([EventProviderPass::class, DoctrineEventDiscoveryPass::class], $passes);

        $this->assertInstanceOf(Bundle::class, $bundle);
        $this->assertArrayHasKey(AsEvent::class, $container->getAttributeAutoconfigurators());
    }

    /**
     * The configuration is loaded the way the kernel does it: the key is the alias of the extension of the bundle.
     */
    public function testItIsConfiguredWithTheCalendrKey(): void
    {
        $extension = (new CalendRBundle())->getContainerExtension();
        $this->assertNotNull($extension);

        $container = new ContainerBuilder();
        $container->registerExtension($extension);
        $container->loadFromExtension('calendr', ['periods' => ['default_first_weekday' => 5]]);
        $container->compile();

        $factory = $container->get(PeriodFactory::class);
        $this->assertInstanceOf(PeriodFactory::class, $factory);
        $this->assertSame(DayOfWeek::FRIDAY, $factory->getFirstWeekday());
    }
}
