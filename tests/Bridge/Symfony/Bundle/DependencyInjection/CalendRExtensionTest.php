<?php

declare(strict_types=1);

namespace CalendR\Test\Bridge\Symfony\Bundle\DependencyInjection;

use CalendR\Bridge\Symfony\Bundle\DependencyInjection\CalendRExtension;
use CalendR\Bridge\Symfony\Bundle\DependencyInjection\Configuration;
use CalendR\Calendar;
use CalendR\DayOfWeek;
use CalendR\Event\EventManager;
use CalendR\Period\PeriodFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class CalendRExtensionTest extends TestCase
{
    public function testExtension(): void
    {
        $config = [];
        $container = new ContainerBuilder();
        (new CalendRExtension())->load($config, $container);

        $this->assertTrue($container->hasDefinition(Calendar::class));
        $this->assertTrue($container->hasDefinition(EventManager::class));

        $this->assertTrue($container->hasAlias('calendr'));
        $this->assertTrue($container->hasAlias('calendr.factory'));
        $this->assertTrue($container->hasAlias('calendr.event_manager'));
    }

    /**
     * The first weekday can be given as a case of the enum (PHP config) or as its value (YAML config).
     */
    public static function provideFirstWeekdays(): iterable
    {
        yield 'enum case' => [DayOfWeek::FRIDAY];
        yield 'enum value' => [5];
    }

    /**
     * The factory is a public service: it must be configured even when the calendar has not been instantiated.
     */
    #[DataProvider('provideFirstWeekdays')]
    public function testItConfiguresTheFactoryWithoutTheCalendar(DayOfWeek|int $firstWeekday): void
    {
        $container = $this->compileContainer(['periods' => ['default_first_weekday' => $firstWeekday]]);

        $factory = $container->get('calendr.factory');
        $this->assertInstanceOf(PeriodFactory::class, $factory);
        $this->assertFalse($container->initialized(Calendar::class));
        $this->assertSame(DayOfWeek::FRIDAY, $factory->getFirstWeekday());
    }

    public function testTheCalendarUsesTheConfiguredFactory(): void
    {
        $container = $this->compileContainer(['periods' => ['default_first_weekday' => DayOfWeek::FRIDAY]]);

        $calendar = $container->get(Calendar::class);
        $this->assertInstanceOf(Calendar::class, $calendar);
        $this->assertSame($container->get(PeriodFactory::class), $calendar->getFactory());
        $this->assertSame(DayOfWeek::FRIDAY, $calendar->getFirstWeekday());
    }

    /**
     * A first weekday chosen at runtime is not reset when the calendar is instantiated.
     */
    public function testTheCalendarDoesNotResetTheFactory(): void
    {
        $container = $this->compileContainer(['periods' => ['default_first_weekday' => DayOfWeek::FRIDAY]]);

        $factory = $container->get(PeriodFactory::class);
        $this->assertInstanceOf(PeriodFactory::class, $factory);
        $factory->setFirstWeekday(DayOfWeek::SUNDAY);

        $container->get(Calendar::class);
        $this->assertSame(DayOfWeek::SUNDAY, $factory->getFirstWeekday());
    }

    public function testTheFirstWeekdayIsMondayByDefault(): void
    {
        $factory = $this->compileContainer([])->get(PeriodFactory::class);

        $this->assertInstanceOf(PeriodFactory::class, $factory);
        $this->assertSame(DayOfWeek::MONDAY, $factory->getFirstWeekday());
    }

    public function testItValidatesIfInvalidConfig(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $containerBuilder = $this->createMock(ContainerBuilder::class);

        $containerBuilder
            ->expects($this->once())
            ->method('getReflectionClass')
            ->with(Configuration::class)
            ->willReturn(new \ReflectionClass(Configuration::class));

        $configs = ['calendr' => ['periods' => ['default_first_weekday' => 34]]];

        $extension = new CalendRExtension();
        $extension->load($configs, $containerBuilder);
    }

    private function compileContainer(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        (new CalendRExtension())->load(['calendr' => $config], $container);
        $container->compile();

        return $container;
    }
}
