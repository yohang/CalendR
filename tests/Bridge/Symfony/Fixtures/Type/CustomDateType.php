<?php

declare(strict_types=1);

namespace App\Type;

use Doctrine\DBAL\Types\DateImmutableType;

/**
 * A date without time that is not one of the Doctrine types, like the "day_point" type of Symfony.
 */
final class CustomDateType extends DateImmutableType
{
}
