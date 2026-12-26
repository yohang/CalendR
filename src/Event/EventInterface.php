<?php

declare(strict_types=1);

namespace CalendR\Event;

/**
 * The explicit way to tell CalendR when an event happens.
 *
 * Implementing it is optional: the #[EventBegin] and #[EventEnd] attributes do the same on any class.
 */
interface EventInterface
{
    public function getBegin(): \DateTimeInterface;

    /**
     * The end of the event, excluded. Null if the event is an instant located at its begin.
     */
    public function getEnd(): ?\DateTimeInterface;
}
