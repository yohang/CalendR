<?php

declare(strict_types=1);

namespace CalendR\Test\Fixtures\Event;

use CalendR\Event\Attribute\AsEvent;
use CalendR\Event\Attribute\EventBegin;

#[AsEvent(provider: 'discoverable', options: ['color' => 'blue', 'query_builder_method' => 42])]
final class DiscoverableEvent
{
    #[EventBegin]
    public ?\DateTimeInterface $at = null;
}
