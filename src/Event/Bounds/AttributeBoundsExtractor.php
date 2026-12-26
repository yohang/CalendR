<?php

declare(strict_types=1);

namespace CalendR\Event\Bounds;

use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;
use CalendR\Event\Exception\InvalidEventBounds;

/**
 * Reads the bounds of events from the properties or methods marked with #[EventBegin] and #[EventEnd].
 *
 * Properties are read whatever their visibility is, and through their "get" hook when they have one.
 */
final class AttributeBoundsExtractor implements EventBoundsExtractorInterface
{
    /**
     * @var array<class-string, BoundsMetadata|null>
     */
    private static array $metadata = [];

    /**
     * Returns where the bounds of the given class are, null if the class has no #[EventBegin] nor #[EventEnd].
     *
     * @param class-string $class
     *
     * @throws InvalidEventBounds
     */
    public static function getMetadata(string $class): ?BoundsMetadata
    {
        if (\array_key_exists($class, self::$metadata)) {
            return self::$metadata[$class];
        }

        $reflection = new \ReflectionClass($class);
        $begin = self::find($reflection, EventBegin::class);
        $end = self::find($reflection, EventEnd::class);

        if (null === $begin) {
            if (null !== $end) {
                throw InvalidEventBounds::missingAttribute($class, EventBegin::class);
            }

            return self::$metadata[$class] = null;
        }

        return self::$metadata[$class] = new BoundsMetadata($begin, $end);
    }

    #[\Override]
    public function supports(object $event): bool
    {
        return null !== self::getMetadata($event::class);
    }

    #[\Override]
    public function getBegin(object $event): \DateTimeInterface
    {
        $begin = self::read($this->getMetadataOf($event)->begin, $event);
        if (!$begin instanceof \DateTimeInterface) {
            throw InvalidEventBounds::notADate($event::class, 'begin', $begin);
        }

        return $begin;
    }

    #[\Override]
    public function getEnd(object $event): \DateTimeInterface
    {
        $end = $this->getMetadataOf($event)->end;
        if (null === $end) {
            return $this->getBegin($event);
        }

        $end = self::read($end, $event);
        if (null === $end) {
            return $this->getBegin($event);
        }

        if (!$end instanceof \DateTimeInterface) {
            throw InvalidEventBounds::notADate($event::class, 'end', $end);
        }

        return $end;
    }

    private function getMetadataOf(object $event): BoundsMetadata
    {
        return self::getMetadata($event::class) ?? throw InvalidEventBounds::unsupported($event::class);
    }

    private static function read(\ReflectionProperty|\ReflectionMethod $member, object $event): mixed
    {
        return $member instanceof \ReflectionProperty ? $member->getValue($event) : $member->invoke($event);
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
