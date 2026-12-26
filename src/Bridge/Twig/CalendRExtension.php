<?php

declare(strict_types=1);

namespace CalendR\Bridge\Twig;

use CalendR\Calendar;
use CalendR\Event\Collection\CollectionInterface;
use CalendR\Event\EventMatcher;
use CalendR\Period\Day;
use CalendR\Period\Month;
use CalendR\Period\PeriodInterface;
use CalendR\Period\Week;
use CalendR\Period\Year;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class CalendRExtension extends AbstractExtension
{
    public function __construct(
        protected readonly Calendar $factory,
        private readonly EventMatcher $matcher = new EventMatcher(),
    ) {
    }

    /**
     * @return array<TwigFunction>
     */
    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('calendr_year', $this->getYear(...)),
            new TwigFunction('calendr_month', $this->getMonth(...)),
            new TwigFunction('calendr_week', $this->getWeek(...)),
            new TwigFunction('calendr_day', $this->getDay(...)),
            new TwigFunction('calendr_events', $this->getEvents(...)),
            new TwigFunction('calendr_event_overlaps', $this->matcher->overlaps(...)),
            new TwigFunction('calendr_event_is_during', $this->matcher->isDuring(...)),
            new TwigFunction('calendr_event_contains', $this->eventContains(...)),
        ];
    }

    public function getYear(\DateTimeInterface|int $yearOrStart): Year
    {
        return $this->factory->getYear($yearOrStart);
    }

    public function getMonth(\DateTimeInterface|int $yearOrStart, ?int $month = null): Month
    {
        return $this->factory->getMonth($yearOrStart, $month);
    }

    public function getWeek(\DateTimeInterface|int $yearOrStart, ?int $week = null): Week
    {
        return $this->factory->getWeek($yearOrStart, $week);
    }

    public function getDay(\DateTimeInterface|int $yearOrStart, ?int $month = null, ?int $day = null): Day
    {
        return $this->factory->getDay($yearOrStart, $month, $day);
    }

    /**
     * @return CollectionInterface<array-key>
     */
    public function getEvents(PeriodInterface $period, array $options = []): CollectionInterface
    {
        return $this->factory->getEvents($period, $options);
    }

    /**
     * Is the event happening at the given date, or during the whole given period?
     */
    public function eventContains(object $event, PeriodInterface|\DateTimeInterface $periodOrDate): bool
    {
        if ($periodOrDate instanceof PeriodInterface) {
            return $this->matcher->containsPeriod($event, $periodOrDate);
        }

        return $this->matcher->contains($event, $periodOrDate);
    }
}
