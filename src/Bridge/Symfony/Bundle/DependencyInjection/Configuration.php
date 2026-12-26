<?php

declare(strict_types=1);

namespace CalendR\Bridge\Symfony\Bundle\DependencyInjection;

use CalendR\DayOfWeek;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    #[\Override]
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('calendr');

        $treeBuilder
            ->getRootNode()
            ->children()
                ->arrayNode('periods')
                    ->addDefaultsIfNotSet()
                    ->children()
                        // A case of the enum, or its value: 0 (Sunday) to 6 (Saturday).
                        ->enumNode('default_first_weekday')
                            ->enumFqcn(DayOfWeek::class)
                            ->defaultValue(DayOfWeek::MONDAY);

        return $treeBuilder;
    }
}
