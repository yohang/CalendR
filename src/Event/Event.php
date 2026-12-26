<?php

declare(strict_types=1);

namespace CalendR\Event;

use CalendR\Event\Exception\InvalidEvent;

/**
 * Concrete implementation of EventInterface.
 *
 * In most cases, you'd better use your own classes as events, with the #[EventBegin] and #[EventEnd] attributes.
 */
final class Event implements EventInterface
{
    private \DateTimeImmutable $begin;

    private ?\DateTimeImmutable $end;

    /**
     * @param \DateTimeInterface|null $end excluded, null for an instant located at $start
     */
    public function __construct(\DateTimeInterface $start, ?\DateTimeInterface $end = null)
    {
        if (null !== $end && $end < $start) {
            throw new InvalidEvent('Events usually start before they end');
        }

        $this->begin = \DateTimeImmutable::createFromInterface($start);
        $this->end = null === $end ? null : \DateTimeImmutable::createFromInterface($end);
    }

    #[\Override]
    public function getBegin(): \DateTimeImmutable
    {
        return $this->begin;
    }

    #[\Override]
    public function getEnd(): ?\DateTimeImmutable
    {
        return $this->end;
    }
}
