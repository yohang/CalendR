<?php

declare(strict_types=1);

namespace CalendR\Event\Bounds;

use CalendR\Event\Exception\InvalidEventBounds;

/**
 * Reads the bounds of events with closures: for the classes that cannot be modified.
 */
final readonly class CallbackBoundsExtractor implements EventBoundsExtractorInterface
{
    /**
     * @param \Closure(object): mixed      $begin
     * @param \Closure(object): mixed|null $end   null when the events are instants
     * @param class-string|null            $class the supported class, null to support any object
     */
    public function __construct(
        private \Closure $begin,
        private ?\Closure $end = null,
        private ?string $class = null,
    ) {
    }

    #[\Override]
    public function supports(object $event): bool
    {
        return null === $this->class || $event instanceof $this->class;
    }

    #[\Override]
    public function getBegin(object $event): \DateTimeInterface
    {
        if (!$this->supports($event)) {
            throw InvalidEventBounds::unsupported($event::class);
        }

        $begin = ($this->begin)($event);
        if (!$begin instanceof \DateTimeInterface) {
            throw InvalidEventBounds::notADate($event::class, 'begin', $begin);
        }

        return $begin;
    }

    #[\Override]
    public function getEnd(object $event): \DateTimeInterface
    {
        $begin = $this->getBegin($event);
        $end = null === $this->end ? null : ($this->end)($event);
        if (null === $end) {
            return $begin;
        }

        if (!$end instanceof \DateTimeInterface) {
            throw InvalidEventBounds::notADate($event::class, 'end', $end);
        }

        return $end;
    }
}
