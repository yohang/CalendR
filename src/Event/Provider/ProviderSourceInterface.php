<?php

declare(strict_types=1);

namespace CalendR\Event\Provider;

/**
 * Gives named providers to the event manager, which only asks for them when events are searched for.
 */
interface ProviderSourceInterface
{
    /**
     * @return iterable<string, ProviderInterface> the providers, by name
     */
    public function getProviders(): iterable;
}
