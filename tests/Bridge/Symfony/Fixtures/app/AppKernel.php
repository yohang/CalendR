<?php

declare(strict_types=1);

use App\Calendar\ShiftQueries;
use App\Controller\ShowCalendar;
use App\Repository\EventRepository;
use App\Type\CustomDateType;
use App\Type\UtcDateTimeType;
use CalendR\Bridge\Symfony\Bundle\CalendRBundle;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\HttpKernel\Log\Logger;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class AppKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        return [
            new FrameworkBundle(),
            new DoctrineBundle(),
            new TwigBundle(),
            new CalendRBundle(),
        ];
    }

    protected function configureContainer(ContainerBuilder $container): void
    {
        $container->setParameter('kernel.debug', true);
        $container->setParameter('kernel.secret', uniqid());

        $container->prependExtensionConfig('framework', ['test' => true]);
        $container->prependExtensionConfig('twig', ['paths' => [__DIR__.'/templates']]);
        $container->prependExtensionConfig('doctrine', [
            'dbal' => [
                'types' => [
                    'utc_datetime' => UtcDateTimeType::class,
                    'custom_date' => CustomDateType::class,
                ],
                'connections' => [
                    'default' => [
                        'url' => 'sqlite:///'.__DIR__.'/var/db.sqlite',
                    ],
                ],
            ],
            'orm' => [
                'mappings' => [
                    'App' => [
                        'is_bundle' => false,
                        'type' => 'attribute',
                        'dir' => __DIR__.'/../Entity',
                        'prefix' => 'App\Entity',
                    ],
                ],
            ],
        ]);

        $container
            ->setDefinition('logger', new Definition(Logger::class))
            ->setArgument('$output', $this->getLogDir().'.log');

        $container->setAlias(Logger::class, LoggerInterface::class);
        $container->setAlias(LoggerInterface::class, 'logger');

        $container
            ->setDefinition(EventRepository::class, new Definition(EventRepository::class))
            ->setPublic(true)
            ->setAutoconfigured(true)
            ->setAutowired(true);

        $container
            ->setDefinition(ShowCalendar::class, new Definition(ShowCalendar::class))
            ->setPublic(true)
            ->setAutoconfigured(true)
            ->setAutowired(true);

        $container
            ->setDefinition(ShiftQueries::class, new Definition(ShiftQueries::class))
            ->setAutowired(true);

        // Like the "App\\: resource: '../src/'" line of the default services.yaml.
        (new PhpFileLoader($container, new FileLocator(__DIR__)))
            ->registerClasses((new Definition())->setAutoconfigured(true), 'App\\Entity\\', '../Entity/*');
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes
            ->add('show_calendar', '/calendar/{year}/{month}')
            ->controller(ShowCalendar::class)
            ->requirements(['year' => '\d{4}', 'month' => '\d{1,2}']);
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }
}
