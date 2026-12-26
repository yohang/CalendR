<?php

declare(strict_types=1);

namespace CalendR\Event;

use CalendR\Event\Bounds\ChainBoundsExtractor;
use CalendR\Event\Bounds\EventBoundsExtractorInterface;
use CalendR\Event\Exception\InvalidEventBounds;
use CalendR\Interval;
use CalendR\Period\PeriodInterface;

/**
 * Compares events with periods and dates.
 *
 * Events and periods are [begin, end[ intervals; an event without end is an instant located at its begin.
 *
 * @api
 */
final readonly class EventMatcher
{
    private EventBoundsExtractorInterface $extractor;

    public function __construct(?EventBoundsExtractorInterface $extractor = null)
    {
        $this->extractor = $extractor ?? ChainBoundsExtractor::createDefault();
    }

    /**
     * @throws InvalidEventBounds
     */
    public function getBegin(object $event): \DateTimeInterface
    {
        return $this->extractor->getBegin($event);
    }

    /**
     * The end of the event (excluded), its begin when the event has no end.
     *
     * @throws InvalidEventBounds
     */
    public function getEnd(object $event): \DateTimeInterface
    {
        return $this->extractor->getEnd($event);
    }

    /**
     * Does a part of the event happen during the period?
     *
     * @throws InvalidEventBounds
     */
    public function overlaps(object $event, PeriodInterface $period): bool
    {
        return $this->overlapsRange($event, $period->getBegin(), $period->getEnd());
    }

    /**
     * Does a part of the event happen in [$begin, $end[?
     *
     * @throws InvalidEventBounds
     */
    public function overlapsRange(object $event, \DateTimeInterface $begin, \DateTimeInterface $end): bool
    {
        return Interval::overlaps($this->getBegin($event), $this->getEnd($event), $begin, $end);
    }

    /**
     * Does the whole event happen during the period?
     *
     * @throws InvalidEventBounds
     */
    public function isDuring(object $event, PeriodInterface $period): bool
    {
        return Interval::includes($period->getBegin(), $period->getEnd(), $this->getBegin($event), $this->getEnd($event));
    }

    /**
     * Does the event last for the whole period?
     *
     * @throws InvalidEventBounds
     */
    public function containsPeriod(object $event, PeriodInterface $period): bool
    {
        return Interval::includes($this->getBegin($event), $this->getEnd($event), $period->getBegin(), $period->getEnd());
    }

    /**
     * Is the event happening at the given date?
     *
     * @throws InvalidEventBounds
     */
    public function contains(object $event, \DateTimeInterface $date): bool
    {
        return Interval::contains($this->getBegin($event), $this->getEnd($event), $date);
    }
}
