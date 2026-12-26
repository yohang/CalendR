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

        $enumNode = $treeBuilder
            ->getRootNode()
            ->children()
                ->arrayNode('periods')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->enumNode('default_first_weekday');

        // EnumNodeDefinition::enumFqcn() is only available since Symfony 6.3
        // @mago-expect analysis:unreachable-else-clause
        if (method_exists($enumNode, 'enumFqcn')) {
            $enumNode
                ->enumFqcn(DayOfWeek::class)
                ->defaultValue(DayOfWeek::MONDAY);
        } else {
            // @codeCoverageIgnoreStart
            $enumNode
                ->values(array_map(static fn (DayOfWeek $dayOfWeek) => $dayOfWeek->value, DayOfWeek::cases()))
                ->defaultValue(DayOfWeek::MONDAY->value)
                ->validate()
                    ->ifNotInArray(array_map(static fn (DayOfWeek $d) => $d->value, DayOfWeek::cases()))
                    ->thenInvalid('Day must be be between 0 (Sunday) and 6 (Saturday)')
                ->end();
            // @codeCoverageIgnoreEnd
        }

        return $treeBuilder;
    }
}
