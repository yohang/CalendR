<?php

declare(strict_types=1);

namespace CalendR\Event\Attribute;

/**
 * Marks the property or the method that gives the begin of an event.
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
final class EventBegin
{
}
