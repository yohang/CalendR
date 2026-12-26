<?php

declare(strict_types=1);

namespace App\Entity;

use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\Table;

/**
 * An entity whose bounds are given by methods: its fields cannot be guessed, and it is not discovered.
 */
#[Entity]
#[Table]
class Meeting
{
    #[Id]
    #[Column]
    #[GeneratedValue(strategy: 'AUTO')]
    public ?int $id = null;

    #[Column]
    public ?\DateTimeImmutable $startsAt = null;

    #[Column]
    public int $minutes = 60;

    #[EventBegin]
    public function getBegin(): ?\DateTimeImmutable
    {
        return $this->startsAt;
    }

    #[EventEnd]
    public function getEnd(): ?\DateTimeImmutable
    {
        return $this->startsAt?->modify(\sprintf('+%d minutes', $this->minutes));
    }
}
