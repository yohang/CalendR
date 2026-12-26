<?php

declare(strict_types=1);

namespace CalendR\Period;

/**
 * For the periods made of whole days: they begin with a day.
 *
 * A day does not always begin at midnight: where daylight saving time starts at midnight, 00:00 does not exist
 * and the day begins at 01:00.
 *
 * @internal
 */
trait DayAligned
{
    protected static function align(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return $date->setTime(0, 0);
    }

    private static function isDayStart(\DateTimeInterface $date): bool
    {
        $date = \DateTimeImmutable::createFromInterface($date);

        // The same instant, not the same object.
        return 0 === ($date <=> self::align($date));
    }
}
