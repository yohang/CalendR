<?php

declare(strict_types=1);

namespace CalendR\Event;

use CalendR\Event\Collection\ArrayCollection;
use CalendR\Event\Collection\CollectionInterface;
use CalendR\Event\Exception\InvalidEventBounds;
use CalendR\Event\Exception\NoProviderFound;
use CalendR\Event\Provider\ProviderInterface;
use CalendR\Event\Provider\ProviderSourceInterface;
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
     * The sources that have not been asked for their providers yet.
     *
     * @var list<ProviderSourceInterface>
     */
    private array $providerSources = [];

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

        foreach ($providers as $name => $provider) {
            $this->addProvider($name, $provider);
        }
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
        $this->loadProviderSources();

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
     * Adds a source of named providers. It is only asked for them when events are searched for the first time,
     * and its providers never replace the ones added with addProvider().
     */
    public function addProviderSource(ProviderSourceInterface $source): void
    {
        $this->providerSources[] = $source;
    }

    private function loadProviderSources(): void
    {
        $sources = $this->providerSources;
        $this->providerSources = [];

        foreach ($sources as $source) {
            foreach ($source->getProviders() as $name => $provider) {
                $this->providers[$name] ??= $provider;
            }
        }
    }
}
