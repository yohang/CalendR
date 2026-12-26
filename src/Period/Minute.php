<?php

declare(strict_types=1);

namespace CalendR\Period;

/**
 * @implements \IteratorAggregate<int, Second>
 * @implements IterablePeriod<int, Second>
 */
final class Minute extends PeriodAbstract implements \IteratorAggregate, \Stringable, IterablePeriod
{
    #[\Override]
    public function getDatePeriod(): \DatePeriod
    {
        return new \DatePeriod($this->begin, new \DateInterval('PT1S'), $this->end);
    }

    #[\Override]
    public function getIterator(): \Traversable
    {
        $current = $this->getFactory()->createSecond($this->begin);
        while ($this->contains($current->getBegin())) {
            /* No need to explicit key as whe start to 0 */
            yield $current;

            $current = $this->getFactory()->createSecond($current->getBegin()->modify('+1 second'));
        }
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->format('i');
    }

    #[\Override]
    public static function isValid(\DateTimeInterface $start): bool
    {
        return '00.000000' === $start->format('s.u');
    }

    #[\Override]
    public static function getDateInterval(): \DateInterval
    {
        return new \DateInterval('PT1M');
    }
}
