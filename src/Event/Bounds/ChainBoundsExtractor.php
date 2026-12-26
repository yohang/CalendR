<?php

declare(strict_types=1);

namespace CalendR\Event\Bounds;

use CalendR\Event\Exception\InvalidEventBounds;

/**
 * Delegates to the first extractor that supports the event.
 */
final readonly class ChainBoundsExtractor implements EventBoundsExtractorInterface
{
    /**
     * @var list<EventBoundsExtractorInterface>
     */
    private array $extractors;

    /**
     * @param iterable<EventBoundsExtractorInterface> $extractors
     */
    public function __construct(iterable $extractors)
    {
        $list = [];
        foreach ($extractors as $extractor) {
            $list[] = $extractor;
        }

        $this->extractors = $list;
    }

    /**
     * EventInterface first (no reflection), then the #[EventBegin] / #[EventEnd] attributes.
     */
    public static function createDefault(): self
    {
        return new self([new InterfaceBoundsExtractor(), new AttributeBoundsExtractor()]);
    }

    #[\Override]
    public function supports(object $event): bool
    {
        return null !== $this->find($event);
    }

    #[\Override]
    public function getBegin(object $event): \DateTimeInterface
    {
        return $this->get($event)->getBegin($event);
    }

    #[\Override]
    public function getEnd(object $event): \DateTimeInterface
    {
        return $this->get($event)->getEnd($event);
    }

    private function get(object $event): EventBoundsExtractorInterface
    {
        return $this->find($event) ?? throw InvalidEventBounds::unsupported($event::class);
    }

    private function find(object $event): ?EventBoundsExtractorInterface
    {
        foreach ($this->extractors as $extractor) {
            if ($extractor->supports($event)) {
                return $extractor;
            }
        }

        return null;
    }
}
