<?php

declare(strict_types=1);

namespace CalendR\Test\Fixtures\Event;

use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;

/**
 * Requires PHP 8.4: its begin is a hooked backed property, its end a virtual one.
 */
final class HookedEvent
{
    #[EventBegin]
    public \DateTimeImmutable $begin {
        get => $this->begin->setTime(8, 0);
    }

    #[EventEnd]
    private \DateTimeImmutable $end {
        get => $this->begin->modify('+1 hour');
    }

    public function __construct(\DateTimeImmutable $day)
    {
        $this->begin = $day;
    }
}
