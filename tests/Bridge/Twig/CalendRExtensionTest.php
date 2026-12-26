<?php

declare(strict_types=1);

namespace CalendR\Test\Bridge\Twig;

use CalendR\Bridge\Twig\CalendRExtension;
use CalendR\Calendar;
use CalendR\Event\Bounds\CallbackBoundsExtractor;
use CalendR\Event\Collection\ArrayCollection;
use CalendR\Event\Event;
use CalendR\Event\EventMatcher;
use CalendR\Period\Day;
use CalendR\Period\Month;
use CalendR\Period\PeriodInterface;
use CalendR\Period\Week;
use CalendR\Period\Year;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFunction;

/**
 * @author Yohan Giarelli <yohan@giarel.li>
 */
final class CalendRExtensionTest extends TestCase
{
    protected CalendRExtension $object;

    protected MockObject $calendar;

    protected function setUp(): void
    {
        $this->calendar = $this->createMock(Calendar::class);
        $this->object = new CalendRExtension($this->calendar);
    }

    public function testItReturnsFunctionNames(): void
    {
        $functions = array_map(
            static fn (TwigFunction $fn): string => $fn->getName(),
            $this->object->getFunctions()
        );

        $this->assertContains('calendr_year', $functions);
        $this->assertContains('calendr_month', $functions);
        $this->assertContains('calendr_week', $functions);
        $this->assertContains('calendr_day', $functions);
        $this->assertContains('calendr_events', $functions);
        $this->assertContains('calendr_event_overlaps', $functions);
        $this->assertContains('calendr_event_is_during', $functions);
        $this->assertContains('calendr_event_contains', $functions);
    }

    public function testItCallsCalendarFunctions(): void
    {
        $period = new Year(new \DateTimeImmutable('2025-01-01'));
        $this->calendar
            ->expects($this->once())
            ->method('getYear')
            ->with(2021)
            ->willReturn($period);

        $this->assertSame($period, $this->call('calendr_year', 2021));

        $period = new Month(new \DateTimeImmutable('2025-01-01'));
        $this->calendar
            ->expects($this->once())
            ->method('getMonth')
            ->with(2021, 12)
            ->willReturn($period);

        $this->assertSame($period, $this->call('calendr_month', 2021, 12));

        $period = new Week(new \DateTimeImmutable('2025-01-01'));
        $this->calendar
            ->expects($this->once())
            ->method('getWeek')
            ->with(2021, 22)
            ->willReturn($period);

        $this->assertSame($period, $this->call('calendr_week', 2021, 22));

        $period = new Day(new \DateTimeImmutable('2025-01-01'));
        $this->calendar
            ->expects($this->once())
            ->method('getDay')
            ->with(1988, 11, 12)
            ->willReturn($period);

        $this->assertSame($period, $this->call('calendr_day', 1988, 11, 12));

        $events = new ArrayCollection([new \stdClass()]);
        $period = $this->createMock(PeriodInterface::class);
        $this->calendar
            ->expects($this->once())
            ->method('getEvents')
            ->with($period)
            ->willReturn($events);

        $this->assertSame($events, $this->call('calendr_events', $period));
    }

    public function testItComparesEventsWithPeriodsAndDates(): void
    {
        $twig = new Environment(new ArrayLoader([
            'overlaps' => '{{ calendr_event_overlaps(event, period) ? "yes" : "no" }}',
            'is_during' => '{{ calendr_event_is_during(event, period) ? "yes" : "no" }}',
            'contains' => '{{ calendr_event_contains(event, period_or_date) ? "yes" : "no" }}',
        ]));
        $twig->addExtension($this->object);

        $morning = new Event(new \DateTimeImmutable('2025-11-02 08:00'), new \DateTimeImmutable('2025-11-02 12:00'));
        $week = new Event(new \DateTimeImmutable('2025-11-01'), new \DateTimeImmutable('2025-11-08'));
        $day = new Day(new \DateTimeImmutable('2025-11-02'));
        $nextDay = new Day(new \DateTimeImmutable('2025-11-03'));

        $this->assertSame('yes', $twig->render('overlaps', ['event' => $morning, 'period' => $day]));
        $this->assertSame('no', $twig->render('overlaps', ['event' => $morning, 'period' => $nextDay]));

        $this->assertSame('yes', $twig->render('is_during', ['event' => $morning, 'period' => $day]));
        $this->assertSame('no', $twig->render('is_during', ['event' => $week, 'period' => $day]));

        $this->assertSame('yes', $twig->render('contains', ['event' => $week, 'period_or_date' => $day]));
        $this->assertSame('no', $twig->render('contains', ['event' => $morning, 'period_or_date' => $day]));
        $this->assertSame('yes', $twig->render('contains', ['event' => $morning, 'period_or_date' => new \DateTimeImmutable('2025-11-02 08:00')]));
        $this->assertSame('no', $twig->render('contains', ['event' => $morning, 'period_or_date' => new \DateTimeImmutable('2025-11-02 12:00')]));
    }

    public function testItUsesTheGivenMatcher(): void
    {
        $extension = new CalendRExtension(
            $this->calendar,
            new EventMatcher(new CallbackBoundsExtractor(static fn (object $event): mixed => $event->at)),
        );

        $event = new \stdClass();
        $event->at = new \DateTimeImmutable('2025-11-02 08:00');

        $this->assertTrue($extension->eventContains($event, new \DateTimeImmutable('2025-11-02 08:00')));
        $this->assertFalse($extension->eventContains($event, new Day(new \DateTimeImmutable('2025-11-02'))));
    }

    /**
     * Calls a Twig function of the extension the way a template does.
     */
    private function call(string $name, mixed ...$arguments): mixed
    {
        foreach ($this->object->getFunctions() as $function) {
            if ($name === $function->getName()) {
                return ($function->getCallable())(...$arguments);
            }
        }

        $this->fail(\sprintf('The extension has no "%s" function.', $name));
    }
}
