<?php

declare(strict_types=1);

namespace CalendR\Test\Fixtures\Event;

/**
 * Overrides the begin without repeating the attribute.
 */
final class OverridingMethodEvent extends BaseMethodEvent
{
    #[\Override]
    public function getBegin(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2025-01-01 12:00:00');
    }
}
