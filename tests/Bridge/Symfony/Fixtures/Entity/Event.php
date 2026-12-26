<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\EventRepository;
use CalendR\Bridge\Doctrine\ORM\DoctrineEventProvider;
use CalendR\Event\Attribute\AsEvent;
use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\Table;

#[Entity(repositoryClass: EventRepository::class)]
#[Table]
#[AsEvent(provider: 'events', options: [DoctrineEventProvider::QUERY_BUILDER_METHOD => 'createCalendarQueryBuilder'])]
class Event
{
    #[Id]
    #[Column]
    #[GeneratedValue(strategy: 'AUTO')]
    public ?int $id = null;

    #[Column]
    #[EventBegin]
    public ?\DateTimeImmutable $begin = null;

    #[Column(nullable: true)]
    #[EventEnd]
    public ?\DateTimeImmutable $end = null;
}
