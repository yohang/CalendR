<?php

declare(strict_types=1);

namespace CalendR\Test\Fixtures\Event;

use CalendR\Event\Attribute\EventEnd;

final class EndOnlyEvent
{
    #[EventEnd]
    public ?\DateTimeInterface $end = null;
}
