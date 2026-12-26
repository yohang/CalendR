<?php

declare(strict_types=1);

use CalendR\Bridge\Twig\CalendRExtension;
use CalendR\Calendar;
use CalendR\Event\Bounds\AttributeBoundsExtractor;
use CalendR\Event\Bounds\ChainBoundsExtractor;
use CalendR\Event\Bounds\EventBoundsExtractorInterface;
use CalendR\Event\Bounds\InterfaceBoundsExtractor;
use CalendR\Event\EventManager;
use CalendR\Event\EventMatcher;
use CalendR\Event\Metadata\EventMetadataFactory;
use CalendR\Period\PeriodFactory;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container) {
    $container->services()
        ->set(EventMetadataFactory::class);

    $container->services()
        ->set(InterfaceBoundsExtractor::class);

    $container->services()
        ->set(AttributeBoundsExtractor::class)
            ->arg('$metadataFactory', service(EventMetadataFactory::class));

    // EventInterface first (no reflection), then the attributes.
    $container->services()
        ->set(ChainBoundsExtractor::class)
            ->arg('$extractors', [service(InterfaceBoundsExtractor::class), service(AttributeBoundsExtractor::class)]);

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
        ->arg('$calendar', service(Calendar::class))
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
