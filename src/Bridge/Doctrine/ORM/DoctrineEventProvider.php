<?php

declare(strict_types=1);

namespace CalendR\Bridge\Doctrine\ORM;

use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;
use CalendR\Event\Exception\InvalidEventBounds;
use CalendR\Event\Metadata\EventMetadataFactory;
use CalendR\Event\Provider\ProviderInterface;
use Doctrine\DBAL\Types\DateImmutableType;
use Doctrine\DBAL\Types\DateTimeImmutableType;
use Doctrine\DBAL\Types\DateTimeType;
use Doctrine\DBAL\Types\DateTimeTzImmutableType;
use Doctrine\DBAL\Types\DateTimeTzType;
use Doctrine\DBAL\Types\DateTimeUtcType;
use Doctrine\DBAL\Types\DateType;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\Types;
use Doctrine\DBAL\Types\VarDateTimeImmutableType;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Psr\Container\ContainerInterface;

/**
 * Provides the entities of a class as events.
 *
 * The queried fields are the mapped properties that have the #[EventBegin] and #[EventEnd] attributes,
 * unless they are given explicitly.
 */
final readonly class DoctrineEventProvider implements ProviderInterface
{
    /**
     * The #[AsEvent] option that names the method that gives the query builder: the name of a method of the entity
     * repository, or the id of a service and the name of its method. See the $queryBuilderMethod constructor argument.
     */
    public const QUERY_BUILDER_METHOD = 'query_builder_method';

    /**
     * The dates that the types, and the custom types that extend them, accept. The first one that matches is used:
     * in DBAL 3, the immutable types extend the mutable ones.
     */
    private const DATE_CLASSES = [
        DateTimeUtcType::class => \DateTime::class,
        DateImmutableType::class => \DateTimeImmutable::class,
        DateTimeImmutableType::class => \DateTimeImmutable::class,
        DateTimeTzImmutableType::class => \DateTimeImmutable::class,
        VarDateTimeImmutableType::class => \DateTimeImmutable::class,
        DateType::class => \DateTime::class,
        DateTimeType::class => \DateTime::class,
        DateTimeTzType::class => \DateTime::class,
    ];

    /**
     * @param class-string                               $class              the entity class
     * @param string|null                                $beginField         the field that holds the begin of the events, guessed
     *                                                                       from #[EventBegin] if null
     * @param string|null                                $endField           the field that holds the end of the events, guessed
     *                                                                       from #[EventEnd] if null; without end field, the
     *                                                                       events are instants
     * @param string|array{string, string}|\Closure|null $queryBuilderMethod what is called with the options and returns the
     *                                                                       QueryBuilder to add the date conditions to: a
     *                                                                       method of the entity repository, a service id and
     *                                                                       its method, or a closure; read from the
     *                                                                       "query_builder_method" option of #[AsEvent] if null
     * @param ContainerInterface|null                    $services           where the service is taken from
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private string $class,
        private ?string $beginField = null,
        private ?string $endField = null,
        private string|array|\Closure|null $queryBuilderMethod = null,
        private EventMetadataFactory $metadataFactory = new EventMetadataFactory(),
        private ?ContainerInterface $services = null,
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

        // The database values are read in the default timezone: the bounds are written in it too.
        $timezone = new \DateTimeZone(date_default_timezone_get());
        $begin = \DateTimeImmutable::createFromInterface($begin)->setTimezone($timezone);
        $end = \DateTimeImmutable::createFromInterface($end)->setTimezone($timezone);

        // Each bound is given to the database the way the field it is compared with is stored.
        $beginType = $this->getParameterType($beginField);
        $queryBuilder
            ->setParameter('calendr_begin', $this->convert($begin, $beginType), $beginType)
            ->setParameter('calendr_end', $this->convert($this->roundUp($end, $beginType), $beginType), $beginType);

        if (null === $endField) {
            // Instants: they are in the period if their begin is.
            return $queryBuilder->andWhere($expr->andX($expr->gte($eventBegin, ':calendr_begin'), $expr->lt($eventBegin, ':calendr_end')));
        }

        // The begin of the period is also compared with the end of the events: another parameter when the types differ.
        $periodBegin = ':calendr_begin';
        $endType = $this->getParameterType($endField);
        if ($endType !== $beginType) {
            $periodBegin = ':calendr_begin_as_end';
            $queryBuilder->setParameter('calendr_begin_as_end', $this->convert($begin, $endType), $endType);
        }

        // [begin, end[ overlap, plus the instants located exactly at the period begin (their end is their begin, or null).
        return $queryBuilder->andWhere($expr->andX(
            $expr->lt($eventBegin, ':calendr_end'),
            $expr->orX($expr->gt($alias.'.'.$endField, $periodBegin), $expr->gte($eventBegin, ':calendr_begin')),
        ));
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
        $method = $this->queryBuilderMethod ?? $this->metadataFactory->getMetadataFor($this->class)->getOption(self::QUERY_BUILDER_METHOD);
        if (null === $method) {
            return $this->entityManager->getRepository($this->class)->createQueryBuilder('evt');
        }

        [$object, $name] = $this->resolveMethod($method);
        if (!method_exists($object, $name)) {
            throw new \LogicException(\sprintf('"%s" has no "%s()" method to create the query builder of "%s".', $object::class, $name, $this->class));
        }

        // @mago-expect analysis:string-member-selector The method is named by the #[AsEvent] option
        $queryBuilder = $object->{$name}($options);
        if (!$queryBuilder instanceof QueryBuilder) {
            throw new \LogicException(\sprintf('"%s::%s()" must return a "%s", "%s" returned.', $object::class, $name, QueryBuilder::class, get_debug_type($queryBuilder)));
        }

        return $queryBuilder;
    }

    /**
     * @return array{object, string} the object and the name of its method
     */
    private function resolveMethod(mixed $method): array
    {
        if ($method instanceof \Closure) {
            return [$method, '__invoke'];
        }

        if (\is_string($method)) {
            return [$this->entityManager->getRepository($this->class), $method];
        }

        $service = \is_array($method) ? $method[0] ?? null : null;
        $name = \is_array($method) ? $method[1] ?? null : null;
        if (!\is_string($service) || !\is_string($name)) {
            throw new \LogicException(\sprintf('The "%s" option of #[AsEvent] on "%s" must be the name of a repository method, or a service id and the name of its method.', self::QUERY_BUILDER_METHOD, $this->class));
        }

        if (null === $this->services || !$this->services->has($service)) {
            throw new \LogicException(\sprintf('The service "%s", which creates the query builder of "%s", is not available. With the Symfony bundle, add the "calendr.event_query_builder" tag to it.', $service, $this->class));
        }

        /** @var object $object */
        $object = $this->services->get($service);

        return [$object, $name];
    }

    /**
     * The type of the field, a date and time when it is unknown.
     */
    private function getParameterType(string $field): string
    {
        return $this->entityManager->getClassMetadata($this->class)->getTypeOfField($field) ?? Types::DATETIME_IMMUTABLE;
    }

    /**
     * A connection can have its own types, which the global registry does not know.
     */
    private function getType(string $name): Type
    {
        $configuration = $this->entityManager->getConnection()->getConfiguration();

        // @mago-expect analysis:deprecated-method Before DBAL 4.6, there is only the global registry
        return method_exists($configuration, 'getTypeProvider') ? $configuration->getTypeProvider()->get($name) : Type::getType($name);
    }

    /**
     * The mutable types refuse immutable dates, and the immutable types refuse mutable ones.
     */
    private function convert(\DateTimeImmutable $date, string $typeName): \DateTimeInterface
    {
        $type = $this->getType($typeName);
        foreach (self::DATE_CLASSES as $typeClass => $dateClass) {
            if ($type instanceof $typeClass) {
                return $dateClass::createFromInterface($date);
            }
        }

        return $date;
    }

    /**
     * A date field has no time, and the database drops the time of the bound: without rounding the end of the period
     * up, the events of its last day would not be asked for. The event manager filters the extra ones.
     */
    private function roundUp(\DateTimeImmutable $end, string $typeName): \DateTimeImmutable
    {
        $type = $this->getType($typeName);
        $isDate = $type instanceof DateImmutableType || $type instanceof DateType;
        if (!$isDate || '00:00:00.000000' === $end->format('H:i:s.u')) {
            return $end;
        }

        return $end->modify('+1 day')->setTime(0, 0);
    }

    /**
     * @throws InvalidEventBounds
     *
     * @return array{string, string|null}
     */
    private function resolveFields(): array
    {
        $metadata = $this->metadataFactory->getMetadataFor($this->class);
        if (null === $metadata->begin) {
            return [$this->beginField ?? throw InvalidEventBounds::missingAttribute($this->class, EventBegin::class), $this->endField];
        }

        return [
            $this->beginField ?? $this->getMappedField($metadata->getBeginProperty(), EventBegin::class, $metadata->begin->getName()),
            $this->endField ?? (null === $metadata->end ? null : $this->getMappedField($metadata->getEndProperty(), EventEnd::class, $metadata->end->getName())),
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
