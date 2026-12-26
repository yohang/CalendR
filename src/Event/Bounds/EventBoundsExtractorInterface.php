<?php

declare(strict_types=1);

namespace CalendR\Event\Bounds;

use CalendR\Event\Exception\InvalidEventBounds;

/**
 * Reads the [begin, end[ interval of an event, whatever the event class is.
 */
interface EventBoundsExtractorInterface
{
    public function supports(object $event): bool;

    /**
     * @throws InvalidEventBounds
     */
    public function getBegin(object $event): \DateTimeInterface;

    /**
     * Never null: the end of an event that has no end is its begin (the event is an instant).
     *
     * @throws InvalidEventBounds
     */
    public function getEnd(object $event): \DateTimeInterface;
}
