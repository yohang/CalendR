<?php

declare(strict_types=1);

namespace CalendR\Event\Discovery;

/**
 * Finds the classes that are marked as event sources with the #[AsEvent] attribute.
 */
interface EventClassLocatorInterface
{
    /**
     * @return list<class-string>
     */
    public function getEventClasses(): array;
}
