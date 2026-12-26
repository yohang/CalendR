<?php

declare(strict_types=1);

namespace App\Entity;

use CalendR\Event\Attribute\EventBegin;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\Table;

/**
 * An entity whose begin is a property that is not mapped: its field cannot be guessed, and it is not discovered.
 */
#[Entity]
#[Table]
class Draft
{
    #[Id]
    #[Column]
    #[GeneratedValue(strategy: 'AUTO')]
    public ?int $id = null;

    #[EventBegin]
    public ?\DateTimeImmutable $at = null;
}
