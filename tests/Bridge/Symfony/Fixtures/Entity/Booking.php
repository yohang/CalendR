<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\Table;

/**
 * The same begin stored with several types: the fields to query have to be given to the provider.
 */
#[Entity]
#[Table]
class Booking
{
    #[Id]
    #[Column]
    #[GeneratedValue(strategy: 'AUTO')]
    public ?int $id = null;

    #[Column(type: 'datetime')]
    public \DateTime $mutable;

    #[Column(type: 'utc_datetime')]
    public \DateTime $utc;

    #[Column(type: 'custom_date')]
    public \DateTimeImmutable $day;

    public function __construct(string $begin)
    {
        $this->mutable = new \DateTime($begin);
        $this->utc = new \DateTime($begin);
        $this->day = new \DateTimeImmutable($begin);
    }
}
