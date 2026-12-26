<?php

declare(strict_types=1);

namespace CalendR\Bridge\Twig;

use CalendR\Calendar;
use CalendR\Event\EventMatcher;
use CalendR\Period\PeriodInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class CalendRExtension extends AbstractExtension
{
    public function __construct(
        private readonly Calendar $calendar,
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
            new TwigFunction('calendr_year', $this->calendar->getYear(...)),
            new TwigFunction('calendr_month', $this->calendar->getMonth(...)),
            new TwigFunction('calendr_week', $this->calendar->getWeek(...)),
            new TwigFunction('calendr_day', $this->calendar->getDay(...)),
            new TwigFunction('calendr_events', $this->calendar->getEvents(...)),
            new TwigFunction('calendr_event_overlaps', $this->matcher->overlaps(...)),
            new TwigFunction('calendr_event_is_during', $this->matcher->isDuring(...)),
            new TwigFunction('calendr_event_contains', $this->eventContains(...)),
        ];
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
