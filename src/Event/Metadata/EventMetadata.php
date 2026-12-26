<?php

declare(strict_types=1);

namespace CalendR\Event\Metadata;

use CalendR\Event\Attribute\AsEvent;

/**
 * What the #[AsEvent], #[EventBegin] and #[EventEnd] attributes say about a class.
 */
final readonly class EventMetadata
{
    /**
     * @param class-string                               $class
     * @param \ReflectionProperty|\ReflectionMethod|null $begin   what has #[EventBegin], null when the class has no bounds
     * @param \ReflectionProperty|\ReflectionMethod|null $end     what has #[EventEnd], null when its events are instants
     * @param AsEvent|null                               $asEvent null when the class is not marked as an event source
     */
    public function __construct(
        public string $class,
        public \ReflectionProperty|\ReflectionMethod|null $begin,
        public \ReflectionProperty|\ReflectionMethod|null $end,
        public ?AsEvent $asEvent,
    ) {
    }

    /**
     * The name of the property that holds the begin, null when there is no begin or when it is given by a method.
     */
    public function getBeginProperty(): ?string
    {
        return $this->begin instanceof \ReflectionProperty ? $this->begin->getName() : null;
    }

    /**
     * The name of the property that holds the end, null when there is no end or when it is given by a method.
     */
    public function getEndProperty(): ?string
    {
        return $this->end instanceof \ReflectionProperty ? $this->end->getName() : null;
    }

    /**
     * The name of the provider of the events of the class: the one given to #[AsEvent], the class name otherwise.
     */
    public function getProviderName(): string
    {
        return $this->asEvent->provider ?? $this->class;
    }

    /**
     * An option given to #[AsEvent], null when it is not set.
     */
    public function getOption(string $name): mixed
    {
        return $this->asEvent->options[$name] ?? null;
    }
}
