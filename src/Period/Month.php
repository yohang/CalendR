<?php

declare(strict_types=1);

namespace CalendR\Period;

/**
 * @implements \IteratorAggregate<int, Week>
 * @implements IterablePeriod<int, Week>
 */
final class Month extends PeriodAbstract implements \IteratorAggregate, \Stringable, IterablePeriod
{
    use DayAligned;

    #[\Override]
    public function getDatePeriod(): \DatePeriod
    {
        return new \DatePeriod($this->begin, new \DateInterval('P1D'), $this->end);
    }

    /**
     * Returns a Day array.
     *
     * @return array<Day>
     */
    public function getDays(): array
    {
        // Not from the DatePeriod: after a day that does not begin at midnight, its dates do not either.
        $days = [];
        $day = $this->getFactory()->createDay($this->begin);
        while ($this->contains($day->getBegin())) {
            $days[] = $day;
            $day = $this->getFactory()->createDay($day->getEnd());
        }

        return $days;
    }

    /**
     * Returns the first day of the first week of month.
     * First day of week is configurable via {@link PeriodFactory}.
     */
    public function getFirstDayOfFirstWeek(): \DateTimeImmutable
    {
        return $this->getFactory()->findFirstDayOfWeek($this->begin);
    }

    /**
     * Returns a Range period that covers all the weeks of this month: from the first day of its first week
     * to the first day of the week that follows its last week (excluded).
     */
    public function getExtendedMonth(): PeriodInterface
    {
        return $this->getFactory()->createRange(
            $this->getFirstDayOfFirstWeek(),
            self::align($this->getLastDayOfLastWeek()->add(new \DateInterval('P1D'))),
        );
    }

    /**
     * Returns the last day of last week of month
     * First day of week is configurable via {@link PeriodFactory}.
     */
    public function getLastDayOfLastWeek(): \DateTimeImmutable
    {
        $lastDay = self::align($this->end->sub(new \DateInterval('P1D')));

        return self::align($this->getFactory()->findFirstDayOfWeek($lastDay)->add(new \DateInterval('P6D')));
    }

    #[\Override]
    public function getIterator(): \Generator
    {
        $current = $this->getFactory()->createWeek($this->getFirstDayOfFirstWeek());
        while ($this->getExtendedMonth()->contains($current->getBegin())) {
            yield (int) $current->getBegin()->format('W') => $current;

            $current = $current->getNext();
        }
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->format('F');
    }

    #[\Override]
    public static function isValid(\DateTimeInterface $start): bool
    {
        return '01' === $start->format('d') && self::isDayStart($start);
    }

    #[\Override]
    public static function getDateInterval(): \DateInterval
    {
        return new \DateInterval('P1M');
    }
}
