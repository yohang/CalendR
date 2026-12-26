<?php

declare(strict_types=1);

namespace CalendR\Bridge\Symfony\Bundle\DependencyInjection;

use CalendR\DayOfWeek;
use CalendR\Period\PeriodFactory;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

final class CalendRExtension extends Extension
{
    /**
     * The key of the configuration. Symfony would name it "calend_r" after the class.
     */
    #[\Override]
    public function getAlias(): string
    {
        return 'calendr';
    }

    #[\Override]
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = $this->getConfiguration($configs, $container);
        \assert(null !== $configuration, 'The extension always has a configuration');

        /** @var array{periods: array{default_first_weekday: DayOfWeek}} $config */
        $config = $this->processConfiguration($configuration, $configs);

        $loader = new PhpFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));
        $loader->load('services.php');

        $container
            ->getDefinition(PeriodFactory::class)
            ->setArgument('$firstWeekday', $config['periods']['default_first_weekday']);
    }
}
