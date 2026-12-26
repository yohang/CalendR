<?php

declare(strict_types=1);

namespace CalendR\Event;

use CalendR\Period\PeriodInterface;

trait EventTrait
{
    abstract public function getBegin(): \DateTimeInterface;

    abstract public function getEnd(): \DateTimeInterface;

    /**
     * An event is a [begin, end[ interval.
     * An instant event (begin = end) is a point in time: it only contains its own begin.
     */
    public function contains(\DateTimeInterface $datetime): bool
    {
        $begin = $this->getBegin();
        $end = $this->getEnd();

        if ($begin >= $end) {
            return $begin <= $datetime && $datetime <= $begin;
        }

        return $begin <= $datetime && $datetime < $end;
    }

    public function containsPeriod(PeriodInterface $period): bool
    {
        return $this->getBegin() <= $period->getBegin() && $this->getEnd() >= $period->getEnd();
    }

    public function isDuring(PeriodInterface $period): bool
    {
        $begin = $this->getBegin();
        $end = $this->getEnd();

        // An instant event (begin = end) is a point in time, not an empty interval.
        if ($begin >= $end) {
            return $period->contains($begin);
        }

        return $period->getBegin() <= $begin && $end <= $period->getEnd();
    }
}
