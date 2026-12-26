<?php

declare(strict_types=1);

use CalendR\Bridge\Twig\CalendRExtension;
use CalendR\Calendar;
use CalendR\Event\Bounds\ChainBoundsExtractor;
use CalendR\Event\Bounds\EventBoundsExtractorInterface;
use CalendR\Event\EventManager;
use CalendR\Event\EventMatcher;
use CalendR\Period\PeriodFactory;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container) {
    $container->services()
        ->set(ChainBoundsExtractor::class)
            ->factory([ChainBoundsExtractor::class, 'createDefault']);

    $container->services()
        ->alias(EventBoundsExtractorInterface::class, ChainBoundsExtractor::class);

    $container->services()
        ->set(EventMatcher::class)
            ->arg('$extractor', service(EventBoundsExtractorInterface::class))
            ->public();

    $container->services()
        ->set(EventManager::class)
            ->arg('$matcher', service(EventMatcher::class))
            ->public();

    $container->services()
        ->set(PeriodFactory::class)
            ->public();

    $container->services()
        ->set(Calendar::class)
            ->arg('$factory', service(PeriodFactory::class))
            ->arg('$eventManager', service(EventManager::class))
            ->public();

    $container->services()
        ->set(CalendRExtension::class)
        ->arg('$factory', service(Calendar::class))
        ->arg('$matcher', service(EventMatcher::class))
        ->tag('twig.extension');

    $container->services()
        ->alias('calendr', Calendar::class)
            ->public();

    $container->services()
        ->alias('calendr.factory', PeriodFactory::class)
            ->public();

    $container->services()
        ->alias('calendr.event_manager', EventManager::class)
            ->public();

    $container->services()
        ->alias('calendr.event_matcher', EventMatcher::class)
            ->public();
};
