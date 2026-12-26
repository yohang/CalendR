<?php

declare(strict_types=1);

namespace CalendR\Test\Fixtures\Event;

use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;

final readonly class MethodEvent
{
    public function __construct(
        private \DateTimeImmutable $startsAt,
        private int $minutes,
    ) {
    }

    #[EventBegin]
    public function startsAt(): \DateTimeImmutable
    {
        return $this->startsAt;
    }

    #[EventEnd]
    private function endsAt(): \DateTimeImmutable
    {
        return $this->startsAt->modify(\sprintf('+%d minutes', $this->minutes));
    }
}
