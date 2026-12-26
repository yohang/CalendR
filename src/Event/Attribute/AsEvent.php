<?php

declare(strict_types=1);

namespace CalendR\Event\Attribute;

/**
 * Marks a class as an event source that can be discovered (i.e. a Doctrine entity).
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AsEvent
{
    /**
     * @param string|null $provider           the name of the provider in the event manager, defaults to the class name
     * @param string|null $queryBuilderMethod a method of the entity repository, called with the provider options,
     *                                        that returns the QueryBuilder the date conditions are added to
     */
    public function __construct(
        public ?string $provider = null,
        public ?string $queryBuilderMethod = null,
    ) {
    }
}
