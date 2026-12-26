<?php

declare(strict_types=1);

namespace CalendR\Test\Fixtures\Event;

use CalendR\Event\Attribute\EventEnd;

/**
 * Its begin is a private property of its parent, its end is redeclared with the attribute.
 */
final class ChildEvent extends ParentEvent
{
    #[EventEnd]
    protected ?\DateTimeInterface $end;
}
