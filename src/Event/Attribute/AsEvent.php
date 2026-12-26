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
     * @param string|null          $provider the name of the provider in the event manager, defaults to the class name
     * @param array<string, mixed> $options  options for what provides the events of the class: each provider documents
     *                                       the ones it reads, and ignores the others
     */
    public function __construct(
        public ?string $provider = null,
        public array $options = [],
    ) {
    }
}
