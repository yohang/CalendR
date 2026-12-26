<?php

declare(strict_types=1);

namespace CalendR\Event\Collection;

use CalendR\Event\EventMatcher;
use CalendR\Period\PeriodInterface;

/**
 * Basic event collection.
 * Juste stores an event as an array and iterates over the array for retrieving.
 *
 * @api
 *
 * @implements \IteratorAggregate<int, object>
 * @implements CollectionInterface<int>
 */
final class ArrayCollection implements CollectionInterface, \IteratorAggregate
{
    /**
     * @param array<int, object> $events
     */
    public function __construct(
        private array $events = [],
        private readonly EventMatcher $matcher = new EventMatcher(),
    ) {
    }

    #[\Override]
    public function add(object $event): void
    {
        $this->events[] = $event;
    }

    #[\Override]
    public function remove(object $event): void
    {
        foreach ($this->events as $key => $internalEvent) {
            if ($event === $internalEvent) {
                unset($this->events[$key]);
            }
        }
    }

    #[\Override]
    public function all(): array
    {
        return array_values($this->events);
    }

    #[\Override]
    public function has(PeriodInterface|\DateTimeInterface|string $index): bool
    {
        return \count($this->find($index)) > 0;
    }

    #[\Override]
    public function find(PeriodInterface|\DateTimeInterface|string $index): array
    {
        if (\is_string($index)) {
            return [];
        }

        $result = [];
        foreach ($this->events as $event) {
            if ($this->matches($event, $index)) {
                $result[] = $event;
            }
        }

        return $result;
    }

    private function matches(object $event, PeriodInterface|\DateTimeInterface $index): bool
    {
        if ($index instanceof PeriodInterface) {
            return $this->matcher->overlaps($event, $index);
        }

        return $this->matcher->contains($event, $index);
    }

    #[\Override]
    public function count(): int
    {
        return \count($this->events);
    }

    #[\Override]
    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->events);
    }
}
