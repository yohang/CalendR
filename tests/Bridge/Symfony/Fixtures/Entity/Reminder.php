<?php

declare(strict_types=1);

namespace App\Entity;

use CalendR\Event\Attribute\AsEvent;
use CalendR\Event\Attribute\EventBegin;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\Table;

/**
 * An event without end: an instant.
 */
#[Entity]
#[Table]
#[AsEvent]
class Reminder
{
    #[Id]
    #[Column]
    #[GeneratedValue(strategy: 'AUTO')]
    public ?int $id = null;

    #[Column]
    #[EventBegin]
    public ?\DateTimeImmutable $at = null;
}
