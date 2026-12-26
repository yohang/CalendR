<?php

declare(strict_types=1);

namespace CalendR\Event\Bounds;

/**
 * Where the #[EventBegin] and #[EventEnd] attributes of a class are.
 */
final readonly class BoundsMetadata
{
    public function __construct(
        public \ReflectionProperty|\ReflectionMethod $begin,
        public \ReflectionProperty|\ReflectionMethod|null $end,
    ) {
    }

    /**
     * The name of the property that holds the begin, null when the begin is given by a method.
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
}
