<?php

declare(strict_types=1);

namespace CalendR;

/**
 * The comparison rules shared by periods and events.
 *
 * An interval is [begin, end[: its begin is included, its end is excluded.
 * An interval that does not end after its begin is an instant: a point in time located at its begin.
 */
final class Interval
{
    public static function isInstant(\DateTimeInterface $begin, \DateTimeInterface $end): bool
    {
        return $begin >= $end;
    }

    /**
     * Is $instant inside [$begin, $end[?
     */
    public static function contains(\DateTimeInterface $begin, \DateTimeInterface $end, \DateTimeInterface $instant): bool
    {
        if (self::isInstant($begin, $end)) {
            return $begin <= $instant && $instant <= $begin;
        }

        return $begin <= $instant && $instant < $end;
    }

    /**
     * Is [$innerBegin, $innerEnd[ entirely inside [$outerBegin, $outerEnd[?
     */
    public static function includes(
        \DateTimeInterface $outerBegin,
        \DateTimeInterface $outerEnd,
        \DateTimeInterface $innerBegin,
        \DateTimeInterface $innerEnd,
    ): bool {
        if (self::isInstant($innerBegin, $innerEnd)) {
            return self::contains($outerBegin, $outerEnd, $innerBegin);
        }

        return $outerBegin <= $innerBegin && $innerEnd <= $outerEnd;
    }

    /**
     * Do [$aBegin, $aEnd[ and [$bBegin, $bEnd[ share at least one instant?
     */
    public static function overlaps(
        \DateTimeInterface $aBegin,
        \DateTimeInterface $aEnd,
        \DateTimeInterface $bBegin,
        \DateTimeInterface $bEnd,
    ): bool {
        if (self::isInstant($aBegin, $aEnd)) {
            return self::contains($bBegin, $bEnd, $aBegin);
        }

        if (self::isInstant($bBegin, $bEnd)) {
            return self::contains($aBegin, $aEnd, $bBegin);
        }

        return $aBegin < $bEnd && $bBegin < $aEnd;
    }
}
