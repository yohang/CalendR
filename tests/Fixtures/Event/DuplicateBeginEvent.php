<?php

declare(strict_types=1);

namespace CalendR\Test\Fixtures\Event;

use CalendR\Event\Attribute\EventBegin;

final class DuplicateBeginEvent
{
    #[EventBegin]
    public ?\DateTimeInterface $begin = null;

    #[EventBegin]
    public function getBegin(): ?\DateTimeInterface
    {
        return $this->begin;
    }
}
