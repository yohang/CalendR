<?php

declare(strict_types=1);

namespace CalendR\Event\Metadata;

use CalendR\Event\Attribute\AsEvent;
use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;
use CalendR\Event\Exception\InvalidEventBounds;

/**
 * The only place where the #[AsEvent], #[EventBegin] and #[EventEnd] attributes are read. Each class is read once.
 *
 * #[EventBegin] and #[EventEnd] are looked for on the properties and the methods of the class and of its parents,
 * whatever their visibility is.
 */
final class EventMetadataFactory
{
    /**
     * @var array<class-string, EventMetadata>
     */
    private array $metadata = [];

    /**
     * @param class-string $class
     *
     * @throws InvalidEventBounds
     */
    public function getMetadataFor(string $class): EventMetadata
    {
        return $this->metadata[$class] ??= self::read(new \ReflectionClass($class));
    }

    /**
     * @param \ReflectionClass<object> $class
     *
     * @throws InvalidEventBounds
     */
    private static function read(\ReflectionClass $class): EventMetadata
    {
        $begin = self::find($class, EventBegin::class);
        $end = self::find($class, EventEnd::class);
        if (null === $begin && null !== $end) {
            throw InvalidEventBounds::missingAttribute($class->getName(), EventBegin::class);
        }

        $asEvent = $class->getAttributes(AsEvent::class)[0] ?? null;

        return new EventMetadata($class->getName(), $begin, $end, $asEvent?->newInstance());
    }

    /**
     * @param \ReflectionClass<object>          $class
     * @param class-string<EventBegin|EventEnd> $attribute
     *
     * @throws InvalidEventBounds
     */
    private static function find(\ReflectionClass $class, string $attribute): \ReflectionProperty|\ReflectionMethod|null
    {
        /** @var array<string, \ReflectionProperty|\ReflectionMethod> $found */
        $found = [];
        for ($current = $class; false !== $current; $current = $current->getParentClass()) {
            foreach ([...$current->getProperties(), ...$current->getMethods()] as $member) {
                if ($member->getDeclaringClass()->getName() !== $current->getName() || [] === $member->getAttributes($attribute)) {
                    continue;
                }

                // An overridden member is the same member: the closest declaration wins.
                $name = $member instanceof \ReflectionProperty ? '$'.$member->getName() : $member->getName().'()';
                $found[$member->isPrivate() ? $current->getName().'::'.$name : $name] ??= $member;
            }
        }

        if (\count($found) > 1) {
            throw InvalidEventBounds::duplicateAttribute($class->getName(), $attribute, array_keys($found));
        }

        $member = array_values($found)[0] ?? null;
        if (!$member instanceof \ReflectionMethod) {
            return $member;
        }

        if ($member->getNumberOfRequiredParameters() > 0) {
            throw InvalidEventBounds::methodRequiresArguments($class->getName(), $member->getName());
        }

        // Reflection does not dispatch: resolve the method from the event class, so an override without attribute is called.
        return $member->isPrivate() ? $member : $class->getMethod($member->getName());
    }
}
