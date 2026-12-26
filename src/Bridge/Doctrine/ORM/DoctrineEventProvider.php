<?php

declare(strict_types=1);

namespace CalendR\Bridge\Doctrine\ORM;

use CalendR\Event\Attribute\AsEvent;
use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;
use CalendR\Event\Bounds\AttributeBoundsExtractor;
use CalendR\Event\Exception\InvalidEventBounds;
use CalendR\Event\Provider\ProviderInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

/**
 * Provides the entities of a class as events.
 *
 * The queried fields are the mapped properties that have the #[EventBegin] and #[EventEnd] attributes,
 * unless they are given explicitly.
 */
final readonly class DoctrineEventProvider implements ProviderInterface
{
    /**
     * @param class-string $class              the entity class
     * @param string|null  $beginField         the field that holds the begin of the events, guessed from #[EventBegin] if null
     * @param string|null  $endField           the field that holds the end of the events, guessed from #[EventEnd] if null;
     *                                         without end field, the events are instants
     * @param string|null  $queryBuilderMethod a method of the entity repository, called with the options, that returns the
     *                                         QueryBuilder to add the date conditions to; read from #[AsEvent] if null
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private string $class,
        private ?string $beginField = null,
        private ?string $endField = null,
        private ?string $queryBuilderMethod = null,
    ) {
    }

    /**
     * @throws InvalidEventBounds
     */
    public function getEventsQueryBuilder(\DateTimeInterface $begin, \DateTimeInterface $end, array $options = []): QueryBuilder
    {
        [$beginField, $endField] = $this->resolveFields();
        $queryBuilder = $this->createQueryBuilder($options);
        $alias = $queryBuilder->getRootAliases()[0] ?? throw new \LogicException(\sprintf('The query builder used to find "%s" events has no root alias.', $this->class));

        $expr = $queryBuilder->expr();
        $eventBegin = $alias.'.'.$beginField;

        if (null === $endField) {
            // Instants: they are in the period if their begin is.
            $condition = $expr->andX($expr->gte($eventBegin, ':calendr_begin'), $expr->lt($eventBegin, ':calendr_end'));
        } else {
            // [begin, end[ overlap, plus the instants located exactly at the period begin (their end is their begin, or null).
            $condition = $expr->andX(
                $expr->lt($eventBegin, ':calendr_end'),
                $expr->orX($expr->gt($alias.'.'.$endField, ':calendr_begin'), $expr->gte($eventBegin, ':calendr_begin')),
            );
        }

        return $queryBuilder
            ->andWhere($condition)
            ->setParameter('calendr_begin', \DateTimeImmutable::createFromInterface($begin), Types::DATETIME_IMMUTABLE)
            ->setParameter('calendr_end', \DateTimeImmutable::createFromInterface($end), Types::DATETIME_IMMUTABLE);
    }

    /**
     * @throws InvalidEventBounds
     */
    public function getEventsQuery(\DateTimeInterface $begin, \DateTimeInterface $end, array $options = []): AbstractQuery
    {
        return $this->getEventsQueryBuilder($begin, $end, $options)->getQuery();
    }

    /**
     * @throws InvalidEventBounds
     */
    #[\Override]
    public function getEvents(\DateTimeInterface $begin, \DateTimeInterface $end, array $options = []): array
    {
        /** @var array<object> */
        return $this->getEventsQuery($begin, $end, $options)->getResult();
    }

    private function createQueryBuilder(array $options): QueryBuilder
    {
        $repository = $this->entityManager->getRepository($this->class);
        $method = $this->queryBuilderMethod ?? $this->getAsEvent()?->queryBuilderMethod;
        if (null === $method) {
            return $repository->createQueryBuilder('evt');
        }

        if (!method_exists($repository, $method)) {
            throw new \LogicException(\sprintf('The repository of "%s" has no "%s()" method ("%s").', $this->class, $method, $repository::class));
        }

        $queryBuilder = $repository->{$method}($options);
        if (!$queryBuilder instanceof QueryBuilder) {
            throw new \LogicException(\sprintf('"%s::%s()" must return a "%s", "%s" returned.', $repository::class, $method, QueryBuilder::class, get_debug_type($queryBuilder)));
        }

        return $queryBuilder;
    }

    private function getAsEvent(): ?AsEvent
    {
        $attribute = (new \ReflectionClass($this->class))->getAttributes(AsEvent::class)[0] ?? null;

        return $attribute?->newInstance();
    }

    /**
     * @throws InvalidEventBounds
     *
     * @return array{string, string|null}
     */
    private function resolveFields(): array
    {
        $bounds = AttributeBoundsExtractor::getMetadata($this->class);
        if (null === $bounds) {
            return [$this->beginField ?? throw InvalidEventBounds::missingAttribute($this->class, EventBegin::class), $this->endField];
        }

        return [
            $this->beginField ?? $this->getMappedField($bounds->getBeginProperty(), EventBegin::class, $bounds->begin->getName()),
            $this->endField ?? (null === $bounds->end ? null : $this->getMappedField($bounds->getEndProperty(), EventEnd::class, $bounds->end->getName())),
        ];
    }

    /**
     * @param class-string $attribute
     *
     * @throws InvalidEventBounds
     */
    private function getMappedField(?string $property, string $attribute, string $member): string
    {
        if (null === $property || !$this->entityManager->getClassMetadata($this->class)->hasField($property)) {
            throw InvalidEventBounds::notMapped($this->class, $attribute, $member);
        }

        return $property;
    }
}
