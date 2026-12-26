<?php

declare(strict_types=1);

namespace CalendR\Event\Attribute;

/**
 * Marks the property or the method that gives the end (excluded) of an event.
 *
 * Optional: an event without end, or with a null end, is an instant located at its begin.
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
final class EventEnd
{
}
