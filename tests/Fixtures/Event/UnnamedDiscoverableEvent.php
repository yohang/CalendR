<?php

declare(strict_types=1);

namespace CalendR\Test\Fixtures\Event;

use CalendR\Event\Attribute\AsEvent;

/**
 * Marked as an event source, without bounds nor provider name.
 */
#[AsEvent]
final class UnnamedDiscoverableEvent
{
}
