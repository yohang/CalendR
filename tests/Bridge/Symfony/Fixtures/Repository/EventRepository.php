<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

final class EventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Event::class);
    }

    /**
     * @param array{max_id?: int} $options
     */
    public function createCalendarQueryBuilder(array $options): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('e');
        if (isset($options['max_id'])) {
            $queryBuilder->andWhere('e.id <= :max_id')->setParameter('max_id', $options['max_id']);
        }

        return $queryBuilder;
    }

    public function notAQueryBuilder(): string
    {
        return 'nope';
    }

    public function createQueryBuilderWithoutRoot(): QueryBuilder
    {
        return $this->getEntityManager()->createQueryBuilder();
    }
}
