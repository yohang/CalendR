<?php

declare(strict_types=1);

namespace CalendR\Period;

/**
 * Interface that all Periods must implement.
 */
interface PeriodInterface
{
    /**
     * Checks if the given period is contained in the current period.
     */
    public function contains(\DateTimeInterface $date): bool;

    /**
     * Gets the DateTime of period begin.
     */
    public function getBegin(): \DateTimeInterface;

    /**
     * Gets the DateTime of the period end.
     */
    public function getEnd(): \DateTimeInterface;

    /**
     * Gets the next period of the same type.
     */
    public function getNext(): self;

    /**
     * Gets the previous period of the same type.
     */
    public function getPrevious(): self;

    // @mago-expect analysis:excess-template-parameter DatePeriod is generic for Psalm and PHPStan
    /**
     * Returns the period as a DatePeriod.
     *
     * @return \DatePeriod<\DateTimeImmutable, \DateTimeImmutable>
     */
    public function getDatePeriod(): \DatePeriod;

    /**
     * Checks if a period is equals to another.
     */
    public function equals(self $period): bool;

    /**
     * Returns true if the period include the other period
     * given as argument.
     */
    public function includes(self $period, bool $strict = true): bool;

    /**
     * Format the period to a string.
     */
    public function format(string $format): string;

    /**
     * Returns if the current period is the current one.
     */
    public function isCurrent(): bool;

    /**
     * Checks if $start is good for building the period.
     */
    public static function isValid(\DateTimeInterface $start): bool;

    /**
     * Returns a \DateInterval equivalent to the period.
     */
    public static function getDateInterval(): \DateInterval;
}
