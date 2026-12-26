<?php

declare(strict_types=1);

namespace CalendR\Event\Exception;

use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\EventInterface;
use CalendR\Exception;

final class InvalidEventBounds extends \LogicException implements Exception
{
    /**
     * @param class-string $class
     */
    public static function unsupported(string $class): self
    {
        return new self(\sprintf(
            'Unable to read the begin and the end of "%s": implement "%s", add a #[%s] attribute, or register an extractor that supports it.',
            $class,
            EventInterface::class,
            EventBegin::class,
        ));
    }

    /**
     * @param class-string $class
     * @param class-string $attribute
     */
    public static function missingAttribute(string $class, string $attribute): self
    {
        return new self(\sprintf('Class "%s" has no property or method with the #[%s] attribute.', $class, $attribute));
    }

    /**
     * @param class-string $class
     * @param class-string $attribute
     * @param list<string> $members
     */
    public static function duplicateAttribute(string $class, string $attribute, array $members): self
    {
        return new self(\sprintf(
            'Class "%s" must have a single #[%s] attribute, found on: %s.',
            $class,
            $attribute,
            implode(', ', $members),
        ));
    }

    /**
     * @param class-string $class
     */
    public static function methodRequiresArguments(string $class, string $method): self
    {
        return new self(\sprintf('Method "%s::%s()" cannot give an event bound: it has required parameters.', $class, $method));
    }

    /**
     * @param class-string $class
     */
    public static function notADate(string $class, string $bound, mixed $value): self
    {
        return new self(\sprintf(
            'The %s of an event must be a "%s", "%s" given by "%s".',
            $bound,
            \DateTimeInterface::class,
            get_debug_type($value),
            $class,
        ));
    }

    /**
     * @param class-string $class
     */
    public static function notMapped(string $class, string $attribute, string $member): self
    {
        return new self(\sprintf(
            'Unable to guess the field to query for "%s": #[%s] is on "%s", which is not a mapped field. Give the field name explicitly.',
            $class,
            $attribute,
            $member,
        ));
    }
}
