<?php

declare(strict_types=1);

namespace App\Entity;

use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\Table;

/**
 * An event stored in date fields (no time), a mutable one and an immutable one.
 */
#[Entity]
#[Table]
class Holiday
{
    #[Id]
    #[Column]
    #[GeneratedValue(strategy: 'AUTO')]
    public ?int $id = null;

    #[Column(type: 'date')]
    #[EventBegin]
    public ?\DateTime $startsOn = null;

    #[Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    #[EventEnd]
    public ?\DateTimeImmutable $endsOn = null;

    /**
     * Not a date field: the time the office opens again.
     */
    #[Column(nullable: true)]
    public ?\DateTimeImmutable $reopensAt = null;
}
