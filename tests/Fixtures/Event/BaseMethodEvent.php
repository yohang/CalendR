<?php

declare(strict_types=1);

namespace CalendR\Test\Fixtures\Event;

use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;

class BaseMethodEvent
{
    #[EventBegin]
    public function getBegin(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2025-01-01 00:00:00');
    }

    #[EventEnd]
    public function getEnd(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2025-01-02 00:00:00');
    }
}
