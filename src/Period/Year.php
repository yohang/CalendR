<?php

declare(strict_types=1);

namespace CalendR\Period;

/**
 * @api
 *
 * @implements \IteratorAggregate<int, Month>
 * @implements IterablePeriod<int, Month>
 */
class Year extends PeriodAbstract implements \IteratorAggregate, \Stringable, IterablePeriod
{
    use DayAligned;

    #[\Override]
    public function getDatePeriod(): \DatePeriod
    {
        return new \DatePeriod($this->begin, new \DateInterval('P1D'), $this->end);
    }

    #[\Override]
    public static function isValid(\DateTimeInterface $start): bool
    {
        return '01-01' === $start->format('d-m') && self::isDayStart($start);
    }

    #[\Override]
    public function getIterator(): \Generator
    {
        $current = $this->getFactory()->createMonth($this->begin);
        while ($this->contains($current->getBegin())) {
            yield (int) $current->getBegin()->format('m') => $current;

            $current = $current->getNext();
        }
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->format('Y');
    }

    #[\Override]
    public static function getDateInterval(): \DateInterval
    {
        return new \DateInterval('P1Y');
    }
}
