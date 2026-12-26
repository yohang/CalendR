<?php

declare(strict_types=1);

namespace CalendR\Event\Bounds;

use CalendR\Event\Exception\InvalidEventBounds;
use CalendR\Event\Metadata\EventMetadata;
use CalendR\Event\Metadata\EventMetadataFactory;

/**
 * Reads the bounds from the property or the method that has the #[EventBegin] / #[EventEnd] attribute.
 *
 * Properties are read whatever their visibility is, and through their "get" hook when they have one.
 */
final readonly class AttributeBoundsExtractor implements EventBoundsExtractorInterface
{
    public function __construct(
        private EventMetadataFactory $metadataFactory = new EventMetadataFactory(),
    ) {
    }

    #[\Override]
    public function supports(object $event): bool
    {
        return null !== $this->metadataFactory->getMetadataFor($event::class)->begin;
    }

    #[\Override]
    public function getBegin(object $event): \DateTimeInterface
    {
        return $this->readBegin($this->metadataFactory->getMetadataFor($event::class), $event);
    }

    #[\Override]
    public function getEnd(object $event): \DateTimeInterface
    {
        $metadata = $this->metadataFactory->getMetadataFor($event::class);

        $end = null === $metadata->end ? null : self::read($metadata->end, $event);
        if (null === $end) {
            // No end, or a null end: the event is an instant.
            return $this->readBegin($metadata, $event);
        }

        if (!$end instanceof \DateTimeInterface) {
            throw InvalidEventBounds::notADate($event::class, 'end', $end);
        }

        return $end;
    }

    /**
     * @throws InvalidEventBounds
     */
    private function readBegin(EventMetadata $metadata, object $event): \DateTimeInterface
    {
        $begin = self::read($metadata->begin ?? throw InvalidEventBounds::unsupported($event::class), $event);
        if (!$begin instanceof \DateTimeInterface) {
            throw InvalidEventBounds::notADate($event::class, 'begin', $begin);
        }

        return $begin;
    }

    private static function read(\ReflectionProperty|\ReflectionMethod $member, object $event): mixed
    {
        return $member instanceof \ReflectionProperty ? $member->getValue($event) : $member->invoke($event);
    }
}
