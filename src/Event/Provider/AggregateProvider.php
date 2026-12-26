<?php

declare(strict_types=1);

namespace CalendR\Event\Provider;

final class AggregateProvider implements ProviderInterface
{
    /**
     * @var list<ProviderInterface>
     */
    private array $providers = [];

    /**
     * @param ProviderInterface[] $providers
     */
    public function __construct(array $providers)
    {
        foreach ($providers as $provider) {
            $this->add($provider);
        }
    }

    public function add(ProviderInterface $provider): void
    {
        $this->providers[] = $provider;
    }

    #[\Override]
    public function getEvents(\DateTimeInterface $begin, \DateTimeInterface $end, array $options = []): array
    {
        $events = [];

        foreach ($this->providers as $provider) {
            $events = array_merge($events, $provider->getEvents($begin, $end, $options));
        }

        return $events;
    }
}
