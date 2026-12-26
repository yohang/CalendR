<?php

declare(strict_types=1);

namespace CalendR\Test\Fixtures\Event;

use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;

class ParentEvent
{
    #[EventBegin]
    private \DateTimeInterface $begin;

    #[EventEnd]
    protected ?\DateTimeInterface $end;

    public function __construct(\DateTimeInterface $begin, ?\DateTimeInterface $end)
    {
        $this->begin = $begin;
        $this->end = $end;
    }
}
