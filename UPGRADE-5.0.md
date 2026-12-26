UPGRADE FROM 4.x TO 5.0
=======================

PHP 8.3 is now required. The Symfony bundle requires Symfony 7.4 or newer.

Events
------

 * `EventTrait` is removed, and `EventInterface` only has `getBegin()` and `getEnd()`. The comparisons are done
   by `CalendR\Event\EventMatcher`:

   | Before | After |
   |---|---|
   | `$event->contains($date)` | `$matcher->contains($event, $date)` |
   | `$event->containsPeriod($period)` | `$matcher->containsPeriod($event, $period)` |
   | `$event->isDuring($period)` | `$matcher->isDuring($event, $period)` |
   | `$period->containsEvent($event)` | `$matcher->overlaps($event, $period)` |

   In Twig templates, use `calendr_event_contains()`, `calendr_event_is_during()` and `calendr_event_overlaps()`.

 * `EventInterface::getEnd()` returns `?\DateTimeInterface`. An implementation that declares
   `getEnd(): \DateTimeInterface` is still valid. A null end means the event is an instant located at its begin.

 * Implementing `EventInterface` is no longer needed. Remove the interface and the trait, and mark the properties
   or the methods that hold the dates:

   ```diff
   -class Meeting implements EventInterface
   +class Meeting
    {
   -    use EventTrait;
   -
   +    #[EventBegin]
        private \DateTimeImmutable $startsAt;
   +
   +    #[EventEnd]
        private \DateTimeImmutable $endsAt;
   -
   -    public function getBegin(): \DateTimeInterface { return $this->startsAt; }
   -    public function getEnd(): \DateTimeInterface { return $this->endsAt; }
    }
   ```

 * `CollectionInterface::add()` / `::remove()`, `ArrayProvider::add()` and `ProviderInterface::getEvents()` are typed
   with `object` instead of `EventInterface`. Custom collections must change the type of their `add()` and
   `remove()` parameter.

 * When the `EventManager` is given an `EventMatcher` with a custom extractor, a custom collection instantiator
   must give the same matcher to the collection it creates: `new IndexedCollection([], null, $matcher)`.

Periods
-------

 * `PeriodInterface::containsEvent()` is removed, use `EventMatcher::overlaps()`. Custom periods can drop it.

 * `Month::getExtendedMonth()` is a `[begin, end[` interval like the other periods: its end is the first day of the
   week that follows the last week of the month, and no longer the last day of this week. To display the last day,
   use `Month::getLastDayOfLastWeek()`.

Timezones
---------

 * `equals()` compares instants. Two periods that begin at the same local time in two timezones are no longer
   equal; two periods that begin at the same instant are, whatever their timezones. The two periods of an hour
   that happens twice, when the time goes back, are no longer equal.

 * `Day`, `Week`, `Month` and `Year` begin with the first instant of a day: 01:00 where daylight saving time
   starts at midnight, 00:00 everywhere else.

 * `Minute`, `Hour`, `Day`, `Week`, `Month` and `Year` refuse a begin with microseconds, which was accepted. `Second`
   already refused it.

 * `IndexedCollection` converts the dates to a single timezone before it calls the index function: the begin of
   the events when they are added, the dates and the periods when they are looked for. It is the default timezone
   of PHP unless another one is given as fourth argument. Nothing changes when the events and the periods are in
   the default timezone.

 * `DoctrineEventProvider` writes the bounds of the period in the default timezone of PHP, the one Doctrine reads
   the stored dates in. The periods of another timezone now get their events.

Interval rules
--------------

Events and periods are `[begin, end[` intervals everywhere. Compared with 4.0.0:

 * an event that ends exactly when a period begins is not in this period;
 * an event that ends exactly when a period ends is during this period;
 * an event whose end is its begin (or null) is an instant: it is in the period that contains its begin, and the
   providers now return it when it is located exactly at the begin of the period.

Symfony bundle
--------------

 * The configuration key is `calendr` instead of `calend_r`:

   ```diff
   -calend_r:
   +calendr:
        periods:
            default_first_weekday: 1
   ```

 * The `default_first_weekday` option is given to the constructor of the `CalendR\Period\PeriodFactory` service, and
   no longer to `Calendar::setFirstWeekday()`. If you replace the definition of this service with your own, give it
   the first weekday yourself.

Doctrine
--------

 * The `CalendR\Bridge\Doctrine\ORM\EventRepository` trait is removed. The repository is no longer the provider:
   use `CalendR\Bridge\Doctrine\ORM\DoctrineEventProvider`.

   ```diff
    #[ORM\Entity(repositoryClass: MeetingRepository::class)]
   +#[AsEvent(provider: 'meetings', options: [DoctrineEventProvider::QUERY_BUILDER_METHOD => 'createCalendarQueryBuilder'])]
    class Meeting
    {
        #[ORM\Column]
   +    #[EventBegin]
        private \DateTimeImmutable $startsAt;

        #[ORM\Column]
   +    #[EventEnd]
        private \DateTimeImmutable $endsAt;
    }
   ```

   ```diff
   -class MeetingRepository extends ServiceEntityRepository implements ProviderInterface
   +class MeetingRepository extends ServiceEntityRepository
    {
   -    use EventRepository;
   -
   -    public function getBeginFieldName(): string { return 'evt.startsAt'; }
   -    public function getEndFieldName(): string { return 'evt.endsAt'; }
   -
   -    public function createQueryBuilderForGetEvent(array $options): QueryBuilder
   +    public function createCalendarQueryBuilder(array $options): QueryBuilder
        {
            return $this->createQueryBuilder('m')->andWhere('m.cancelled = false');
        }
    }
   ```

   The method can also be on any other service: `[MeetingQueries::class, 'forCalendar']` instead of its name.

   Any root alias can be used. The query parameters are now named `calendr_begin` and `calendr_end`.

 * With the Symfony bundle, the entities that have the `#[AsEvent]` attribute are registered as providers, named
   after `provider` (the class name by default). Without the bundle:
   `$eventManager->addProvider('meetings', new DoctrineEventProvider($entityManager, Meeting::class))`.

 * `getEventsQueryBuilder()` and `getEventsQuery()` are available on `DoctrineEventProvider`.

 * Two entities cannot have the same `provider` name in `#[AsEvent]`: `EventManager::find()` throws a
   `DuplicateProvider` exception.

Removed classes and methods
---------------------------

 * The `CalendR\Event\Exception\NotFound`, `CalendR\Period\Exception\InvalidArgument` and
   `CalendR\Period\Exception\NotAWeekday` exceptions are removed: CalendR never threw them.

 * `ArrayProvider` is no longer iterable nor countable, and `ArrayProvider::all()` is removed: keep the events you
   add in your own array, or ask for them with `getEvents()`.

 * The `getYear()`, `getMonth()`, `getWeek()`, `getDay()` and `getEvents()` methods of the Twig extension are
   removed, call them on `CalendR\Calendar`. The Twig functions are unchanged. The first constructor argument of
   the extension is named `$calendar` instead of `$factory`.

 * `AggregateProvider` throws a `TypeError` instead of an `InvalidArgumentException` when it is given something
   that is not a provider.
