<?php

declare(strict_types=1);

namespace CalendR\Event\Provider;

use CalendR\Event\EventMatcher;

final class ArrayProvider implements ProviderInterface
{
    /**
     * @var list<object>
     */
    private array $events = [];

    public function __construct(
        private readonly EventMatcher $matcher = new EventMatcher(),
    ) {
    }

    #[\Override]
    public function getEvents(\DateTimeInterface $begin, \DateTimeInterface $end, array $options = []): array
    {
        $events = [];
        foreach ($this->events as $event) {
            if ($this->matcher->overlapsRange($event, $begin, $end)) {
                $events[] = $event;
            }
        }

        return $events;
    }

    public function add(object $event): void
    {
        $this->events[] = $event;
    }
}
