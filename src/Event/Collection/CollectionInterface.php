<?php

declare(strict_types=1);

namespace CalendR\Event\Collection;

use CalendR\Period\PeriodInterface;

/**
 * Represents an event collection.
 *
 * @api
 *
 * @template-covariant TKey
 *
 * @extends \Traversable<TKey, mixed>
 */
interface CollectionInterface extends \Countable, \Traversable
{
    /**
     * Adds an event to the collection.
     */
    public function add(object $event): void;

    /**
     * Removes an event from the collection.
     */
    public function remove(object $event): void;

    /**
     * Return all events;.
     *
     * @return list<object>
     */
    public function all(): array;

    /**
     * Returns if there is events corresponding to $index period.
     */
    public function has(PeriodInterface|\DateTimeInterface|string $index): bool;

    /**
     * Find events in the collection.
     *
     * @return list<object>
     */
    public function find(PeriodInterface|\DateTimeInterface|string $index): array;
}
