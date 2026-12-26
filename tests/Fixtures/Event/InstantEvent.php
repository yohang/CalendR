<?php

declare(strict_types=1);

namespace CalendR\Test\Fixtures\Event;

use CalendR\Event\Attribute\EventBegin;

final readonly class InstantEvent
{
    public function __construct(
        #[EventBegin]
        public mixed $at,
    ) {
    }
}
