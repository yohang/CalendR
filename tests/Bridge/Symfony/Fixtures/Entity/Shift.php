<?php

declare(strict_types=1);

namespace App\Entity;

use App\Calendar\ShiftQueries;
use CalendR\Bridge\Doctrine\ORM\DoctrineEventProvider;
use CalendR\Event\Attribute\AsEvent;
use CalendR\Event\Attribute\EventBegin;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\Table;

/**
 * An entity whose query builder is given by a service.
 */
#[Entity]
#[Table]
#[AsEvent(provider: 'shifts', options: [DoctrineEventProvider::QUERY_BUILDER_METHOD => [ShiftQueries::class, 'forCalendar']])]
class Shift
{
    #[Id]
    #[Column]
    #[GeneratedValue(strategy: 'AUTO')]
    public ?int $id = null;

    #[Column]
    public string $team = '';

    #[Column]
    #[EventBegin]
    public ?\DateTimeImmutable $at = null;
}
