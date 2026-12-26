<?php

declare(strict_types=1);

namespace CalendR\Period;

/**
 * @implements \IteratorAggregate<int, Hour>
 * @implements IterablePeriod<int, Hour>
 */
final class Day extends PeriodAbstract implements \IteratorAggregate, \Stringable, IterablePeriod
{
    use DayAligned;

    #[\Override]
    public function getDatePeriod(): \DatePeriod
    {
        return new \DatePeriod($this->begin, new \DateInterval('P1D'), $this->end);
    }

    #[\Override]
    public function getIterator(): \Generator
    {
        $current = $this->getFactory()->createHour($this->begin);
        while ($this->contains($current->getBegin())) {
            /* No need to explicit key as whe start to 0 */
            yield $current;

            $current = $current->getNext();
        }
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->format('l');
    }

    #[\Override]
    public static function isValid(\DateTimeInterface $start): bool
    {
        return self::isDayStart($start);
    }

    #[\Override]
    public static function getDateInterval(): \DateInterval
    {
        return new \DateInterval('P1D');
    }
}
