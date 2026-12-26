<?php

declare(strict_types=1);

namespace CalendR\Test\Fixtures\Event;

use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;

final readonly class InvalidEndEvent
{
    public function __construct(
        #[EventBegin]
        public \DateTimeInterface $begin,
        #[EventEnd]
        public mixed $end,
    ) {
    }
}
