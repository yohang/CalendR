<?php

declare(strict_types=1);

namespace CalendR\Test\Fixtures\Event;

use CalendR\Event\Attribute\EventBegin;

class ShadowedBeginEvent
{
    #[EventBegin]
    private ?\DateTimeInterface $begin = null;
}
