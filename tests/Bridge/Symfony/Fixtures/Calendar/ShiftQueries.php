<?php

declare(strict_types=1);

namespace App\Calendar;

use App\Entity\Shift;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

/**
 * A private service that is not a repository, only named by the #[AsEvent] attribute of Shift.
 */
final readonly class ShiftQueries
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param array{team?: string} $options
     */
    public function forCalendar(array $options): QueryBuilder
    {
        $queryBuilder = $this->entityManager->createQueryBuilder()->select('s')->from(Shift::class, 's');
        if (isset($options['team'])) {
            $queryBuilder->andWhere('s.team = :team')->setParameter('team', $options['team']);
        }

        return $queryBuilder;
    }
}
