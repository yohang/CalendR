<?php

declare(strict_types=1);

namespace CalendR\Event\Bounds;

use CalendR\Event\EventInterface;
use CalendR\Event\Exception\InvalidEventBounds;

/**
 * Reads the bounds of events that implement EventInterface.
 */
final class InterfaceBoundsExtractor implements EventBoundsExtractorInterface
{
    #[\Override]
    public function supports(object $event): bool
    {
        return $event instanceof EventInterface;
    }

    #[\Override]
    public function getBegin(object $event): \DateTimeInterface
    {
        if (!$event instanceof EventInterface) {
            throw InvalidEventBounds::unsupported($event::class);
        }

        return $event->getBegin();
    }

    #[\Override]
    public function getEnd(object $event): \DateTimeInterface
    {
        if (!$event instanceof EventInterface) {
            throw InvalidEventBounds::unsupported($event::class);
        }

        return $event->getEnd() ?? $event->getBegin();
    }
}
