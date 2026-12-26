<?php

declare(strict_types=1);

namespace CalendR\Test\Fixtures\Event;

use CalendR\Event\Attribute\EventBegin;

/**
 * Its private begin does not override the private begin of its parent: the class has two begins.
 */
final class ShadowingBeginEvent extends ShadowedBeginEvent
{
    #[EventBegin]
    private ?\DateTimeInterface $begin = null;
}
