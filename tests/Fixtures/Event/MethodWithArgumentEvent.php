<?php

declare(strict_types=1);

namespace CalendR\Test\Fixtures\Event;

use CalendR\Event\Attribute\EventBegin;

final class MethodWithArgumentEvent
{
    #[EventBegin]
    public function getBegin(string $timezone): \DateTimeInterface
    {
        return new \DateTimeImmutable('now', new \DateTimeZone($timezone));
    }
}
