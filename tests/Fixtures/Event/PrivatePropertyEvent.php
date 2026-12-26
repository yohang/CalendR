<?php

declare(strict_types=1);

namespace CalendR\Test\Fixtures\Event;

use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;

final class PrivatePropertyEvent
{
    #[EventBegin]
    private \DateTimeInterface $startsAt;

    #[EventEnd]
    private \DateTimeInterface $endsAt;

    public function __construct(\DateTimeInterface $startsAt, \DateTimeInterface $endsAt)
    {
        $this->startsAt = $startsAt;
        $this->endsAt = $endsAt;
    }
}
