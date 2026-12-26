<?php

declare(strict_types=1);

namespace CalendR\Event\Exception;

use CalendR\Event\Attribute\AsEvent;
use CalendR\Exception;

final class DuplicateProvider extends \LogicException implements Exception
{
    public static function named(string $name): self
    {
        return new self(\sprintf(
            'Several event providers are named "%s". Provider names must be unique: when they come from #[%s], give each class its own "provider".',
            $name,
            AsEvent::class,
        ));
    }
}
