<?php

declare(strict_types=1);

namespace CalendR\Period;

use CalendR\Exception;
use CalendR\Interval;

/**
 * An abstract class that represent a date period and provide some base helpers.
 */
abstract class PeriodAbstract implements PeriodInterface
{
    protected \DateTimeImmutable $begin;

    protected \DateTimeImmutable $end;

    /**
     * @throws Exception
     */
    public function __construct(\DateTimeInterface $begin, protected ?PeriodFactoryInterface $factory = null)
    {
        if (!static::isValid($begin)) {
            throw $this->createInvalidException();
        }

        $this->begin = \DateTimeImmutable::createFromInterface($begin);
        $this->end = $this->begin->add($this->getDateInterval());
    }

    #[\Override]
    public function contains(\DateTimeInterface $date): bool
    {
        return Interval::contains($this->begin, $this->end, $date);
    }

    #[\Override]
    public function equals(PeriodInterface $period): bool
    {
        return
            $period instanceof static
            && $this->begin->format('Y-m-d-H-i-s') === $period->getBegin()->format('Y-m-d-H-i-s');
    }

    #[\Override]
    public function includes(PeriodInterface $period, bool $strict = true): bool
    {
        if ($strict) {
            return Interval::includes($this->begin, $this->end, $period->getBegin(), $period->getEnd());
        }

        return Interval::overlaps($this->begin, $this->end, $period->getBegin(), $period->getEnd());
    }

    #[\Override]
    public function format(string $format): string
    {
        return $this->begin->format($format);
    }

    #[\Override]
    public function isCurrent(): bool
    {
        return $this->contains(new \DateTimeImmutable());
    }

    /**
     * @throws Exception
     */
    #[\Override]
    public function getNext(): PeriodInterface
    {
        // @mago-expect analysis:unsafe-instantiation
        return new static($this->end, $this->factory);
    }

    /**
     * @throws Exception
     */
    #[\Override]
    public function getPrevious(): PeriodInterface
    {
        $start = $this->begin->sub(static::getDateInterval());

        // @mago-expect analysis:unsafe-instantiation
        return new static($start, $this->factory);
    }

    #[\Override]
    public function getBegin(): \DateTimeImmutable
    {
        return $this->begin;
    }

    #[\Override]
    public function getEnd(): \DateTimeImmutable
    {
        return $this->end;
    }

    protected function getFactory(): PeriodFactoryInterface
    {
        if (null === $this->factory) {
            $this->factory = new PeriodFactory();
        }

        return $this->factory;
    }

    protected function createInvalidException(): Exception
    {
        $class = 'CalendR\Period\Exception\NotA'.(new \ReflectionClass($this))->getShortName();
        // @mago-expect analysis:unknown-class-instantiation The class name is built from the period name
        $exception = new $class();
        \assert($exception instanceof Exception, 'Period exceptions extend the base period exception');

        return $exception;
    }
}
