<?php

declare(strict_types=1);

namespace CalendR\Event;

use CalendR\Event\Collection\ArrayCollection;
use CalendR\Event\Collection\CollectionInterface;
use CalendR\Event\Exception\InvalidEventBounds;
use CalendR\Event\Exception\NoProviderFound;
use CalendR\Event\Provider\ProviderInterface;
use CalendR\Period\PeriodInterface;

/**
 * @api
 */
class EventManager
{
    /**
     * @var array<string, ProviderInterface>
     */
    protected array $providers = [];

    /**
     * Provider sources that have not been iterated yet.
     *
     * @var list<iterable<string, ProviderInterface>>
     */
    private array $lazyProviders = [];

    /**
     * The callable used to instantiate the event collection.
     *
     * @var callable():CollectionInterface<array-key>
     */
    protected $collectionInstantiator;

    /**
     * @param iterable<string, ProviderInterface>              $providers
     * @param (callable():CollectionInterface<array-key>)|null $collectionInstantiator
     */
    public function __construct(
        iterable $providers = [],
        ?callable $collectionInstantiator = null,
        private readonly EventMatcher $matcher = new EventMatcher(),
    ) {
        $this->collectionInstantiator = $collectionInstantiator ?? static fn (): ArrayCollection => new ArrayCollection([], $matcher);

        $this->addProviders($providers);
    }

    /**
     * find events that match the given period (during or over).
     *
     * @param array{providers?: list<string>|string} $options
     *
     * @throws NoProviderFound
     * @throws InvalidEventBounds
     *
     * @return CollectionInterface<array-key>
     */
    public function find(PeriodInterface $period, array $options = []): CollectionInterface
    {
        $this->resolveLazyProviders();

        if (0 === \count($this->providers)) {
            throw new NoProviderFound();
        }

        // Check if there's a provider option provided, used to filter the used providers
        $providers = $options['providers'] ?? [];
        if (!\is_array($providers)) {
            $providers = [$providers];
        }

        // Instantiate an event collection
        $collectionInstantiator = $this->collectionInstantiator;
        $collection = $collectionInstantiator();
        foreach ($this->providers as $name => $provider) {
            if (\count($providers) > 0 && !\in_array($name, $providers, true)) {
                continue;
            }

            // Add matching events to the collection
            foreach ($provider->getEvents($period->getBegin(), $period->getEnd(), $options) as $event) {
                if ($this->matcher->overlaps($event, $period)) {
                    $collection->add($event);
                }
            }
        }

        return $collection;
    }

    public function addProvider(string $name, ProviderInterface $provider): void
    {
        $this->providers[$name] = $provider;
    }

    /**
     * Adds a source of named providers. It is only iterated when events are searched for the first time,
     * and never replaces a provider added with addProvider().
     *
     * @param iterable<string, ProviderInterface> $providers
     */
    public function addProviders(iterable $providers): void
    {
        $this->lazyProviders[] = $providers;
    }

    private function resolveLazyProviders(): void
    {
        $lazyProviders = $this->lazyProviders;
        $this->lazyProviders = [];

        foreach ($lazyProviders as $providers) {
            foreach ($providers as $name => $provider) {
                $this->providers[$name] ??= $provider;
            }
        }
    }
}
