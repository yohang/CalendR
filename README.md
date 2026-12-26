CalendR, Object Oriented calendar management for PHP
====================================================

CalendR represents years, months, weeks, days, hours, minutes and seconds as PHP objects. You can iterate over them,
compare them, move from one to the next, and find the events that happen during any of them.

It requires PHP 8.3 and has no other dependency. Doctrine ORM, Symfony and Twig integrations are included.

[![CI Status](https://github.com/yohang/CalendR/actions/workflows/ci.yml/badge.svg)](https://github.com/yohang/CalendR/actions/workflows/ci.yml)
[![Coverage Status](https://coveralls.io/repos/github/yohang/CalendR/badge.svg?branch=main)](https://coveralls.io/github/yohang/CalendR?branch=main)
[![Mutation testing badge](https://img.shields.io/endpoint?style=flat&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fyohang%2FCalendR%2Fmain)](https://dashboard.stryker-mutator.io/reports/github.com/yohang/CalendR/main)

Features
--------

* Iterable periods, from the year to the second, and ranges between two dates
* Configurable first day of the week
* Any object can be an event, with two attributes
* Events from several providers: arrays, Doctrine ORM, your own, with an optional PSR-16 cache
* Comparison of events with periods and dates
* Support of timezones and daylight saving time
* Symfony bundle
* Twig extension

Installation
------------

```bash
composer require yohang/calendr
```

To upgrade from 4.x, read [UPGRADE-5.0.md](UPGRADE-5.0.md).

Periods
-------

### Getting a period

```php
use CalendR\Calendar;

$calendar = new Calendar();

$calendar->getYear(2025);
$calendar->getMonth(2025, 1);
$calendar->getWeek(2025, 3); // ISO week number
$calendar->getDay(2025, 1, 15);
$calendar->getHour(2025, 1, 15, 10);
$calendar->getMinute(2025, 1, 15, 10, 30);
$calendar->getSecond(2025, 1, 15, 10, 30, 0);
```

These methods also accept a date, which must be the begin of the period. `getWeek()` accepts any day of the week:

```php
$calendar->getMonth(new \DateTimeImmutable('2025-01-01'));
$calendar->getWeek(new \DateTimeImmutable('2025-01-15'));
```

A date that does not begin a period throws an exception: `NotAMonth`, `NotADay`... All the exception classes of
CalendR implement `CalendR\Exception`.

A range is a period between any two dates:

```php
$calendar->getFactory()->createRange(new \DateTimeImmutable('2025-01-10'), new \DateTimeImmutable('2025-01-25'));
```

### Iterating

| Period   | Iterates over | Keys                    |
|----------|---------------|-------------------------|
| `Year`   | `Month`       | month number, from 1    |
| `Month`  | `Week`        | ISO week number         |
| `Week`   | `Day`         | date, `d-m-Y`           |
| `Day`    | `Hour`        | from 0                  |
| `Hour`   | `Minute`      | from 0                  |
| `Minute` | `Second`      | from 0                  |

`Second` and `Range` are not iterable.

```php
foreach ($calendar->getMonth(2025, 1) as $number => $week) {
    foreach ($week as $day) {
        echo $day->format('Y-m-d');
    }
}
```

A month gives complete weeks, so the first and the last ones can contain days of the previous and the next month. Use
`$month->includes($day)` to tell them apart, or `$month->getDays()` to only get the days of the month.

### Using a period

```php
$month = $calendar->getMonth(2025, 1);

$month->getBegin();    // 2025-01-01 00:00, a DateTimeImmutable
$month->getEnd();      // 2025-02-01 00:00, excluded
$month->getNext();     // February 2025
$month->getPrevious(); // December 2024
$month->format('F Y'); // formats the begin of the period

$month->contains(new \DateTimeImmutable('2025-01-15')); // is the date in the period?
$month->includes($day);                                 // is the whole day in the month?
$month->includes($week, false);                         // is a part of the week in the month?
$month->equals($otherMonth);
$month->isCurrent();

$month->getDatePeriod(); // the native DatePeriod
```

Periods are immutable: `getNext()` and `getPrevious()` return new objects.

Some periods have their own methods:

* `Week::getNumber()`: the ISO week number.
* `Month::getDays()`: the days of the month.
* `Month::getFirstDayOfFirstWeek()` and `Month::getLastDayOfLastWeek()`: the first and the last day to display in a
  calendar page.
* `Month::getExtendedMonth()`: the range that covers all the weeks of the month. Use it to find the events of a
  calendar page.

### First day of the week

Weeks begin on Monday by default.

```php
use CalendR\Calendar;
use CalendR\DayOfWeek;
use CalendR\Period\PeriodFactory;

$calendar = new Calendar(new PeriodFactory(DayOfWeek::SUNDAY));

// or, on an existing calendar
$calendar->setFirstWeekday(DayOfWeek::SUNDAY);
```

Events
------

### Defining an event

An event is any object that has a begin and, optionally, an end. Put the `#[EventBegin]` and `#[EventEnd]` attributes
on the properties or the methods that give them. Their visibility does not matter.

```php
use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;

class Meeting
{
    public function __construct(
        public string $title,
        #[EventBegin]
        private \DateTimeImmutable $startsAt,
        #[EventEnd]
        private ?\DateTimeImmutable $endsAt = null,
    ) {
    }
}
```

You can also implement `CalendR\Event\EventInterface`, or use the `CalendR\Event\Event` class, which only has a begin
and an end.

The end of events and periods is excluded: an event that ends at midnight does not happen on the next day. An event
without end, or with a null end, is an instant located at its begin.

### Finding events

Events come from providers, which are registered in the event manager:

```php
use CalendR\Event\Provider\ArrayProvider;

$provider = new ArrayProvider();
$provider->add(new Meeting('Weekly', new \DateTimeImmutable('2025-01-15 10:00'), new \DateTimeImmutable('2025-01-15 11:00')));

$calendar->getEventManager()->addProvider('meetings', $provider);

$events = $calendar->getEvents($calendar->getMonth(2025, 1));
```

The result is a collection. You can search in it without asking the providers again:

```php
foreach ($events as $event) {
    // ...
}

$events->find($calendar->getDay(2025, 1, 15));              // the events of a day
$events->find(new \DateTimeImmutable('2025-01-15 10:30'));  // the events at a date
$events->has($calendar->getDay(2025, 1, 15));
$events->all();
count($events);
```

The second argument of `getEvents()` is an array of options. `providers` restricts the search to some providers. All
the options are given to the providers, so you can add your own:

```php
$calendar->getEvents($month, ['providers' => ['meetings', 'holidays'], 'room' => 12]);
```

### Writing a provider

```php
use CalendR\Event\Provider\ProviderInterface;

class MeetingProvider implements ProviderInterface
{
    public function getEvents(\DateTimeInterface $begin, \DateTimeInterface $end, array $options = []): array
    {
        // Query a database, an API...
        return [];
    }
}
```

A provider can return more events than needed: the event manager only keeps the ones that happen during the period.

### Provided providers

* `ArrayProvider`: events in memory.
* `DoctrineEventProvider`: the entities of a class, see [Doctrine ORM](#doctrine-orm).
* `AggregateProvider`: several providers under a single name.
* `Psr16CacheProvider`: keeps the events of another provider in a PSR-16 cache.

```php
use CalendR\Event\Provider\AggregateProvider;
use CalendR\Event\Provider\Psr16CacheProvider;

$manager = $calendar->getEventManager();
$manager->addProvider('all', new AggregateProvider([$meetings, $holidays]));
$manager->addProvider('api', new Psr16CacheProvider($cache, $apiProvider, lifetime: 3600, namespace: 'api'));
```

To create providers only when events are searched for, implement `ProviderSourceInterface` and register it with
`EventManager::addProviderSource()`.

### Comparing events and periods

```php
use CalendR\Event\EventMatcher;

$matcher = new EventMatcher();

$matcher->overlaps($event, $day);       // a part of the event happens during the day
$matcher->isDuring($event, $day);       // the whole event happens during the day
$matcher->containsPeriod($event, $day); // the event lasts for the whole day
$matcher->contains($event, $date);      // the event is happening at this date

$matcher->getBegin($event);
$matcher->getEnd($event);               // the begin if the event has no end
```

### Classes you cannot modify

Tell CalendR how to read the dates with closures:

```php
use CalendR\Calendar;
use CalendR\Event\Bounds\CallbackBoundsExtractor;
use CalendR\Event\Bounds\ChainBoundsExtractor;
use CalendR\Event\EventManager;
use CalendR\Event\EventMatcher;

$matcher = new EventMatcher(new ChainBoundsExtractor([
    new CallbackBoundsExtractor(
        begin: static fn (ThirdPartyEvent $event) => $event->start(),
        end: static fn (ThirdPartyEvent $event) => $event->finish(),
        class: ThirdPartyEvent::class,
    ),
    ChainBoundsExtractor::createDefault(), // EventInterface and attributes
]));

$calendar = new Calendar(eventManager: new EventManager(matcher: $matcher));
```

`ArrayProvider` also compares events: give it the same matcher, `new ArrayProvider($matcher)`.

For any other need, implement `EventBoundsExtractorInterface`.

### Indexed collection

The default collection compares each of its events at each search. `IndexedCollection` groups them by the day they
begin on, which is faster when there are many of them:

```php
use CalendR\Event\Collection\IndexedCollection;
use CalendR\Event\EventManager;

$manager = new EventManager(collectionInstantiator: static fn () => new IndexedCollection());
```

It has limits: an event is only found on the day it begins, and searching for a period gives the events of its first
day. Iterating over it gives lists of events by day, use `all()` to get the events. Another index can be chosen with
the second argument, a function that receives a date and returns a string.

Doctrine ORM
------------

`DoctrineEventProvider` finds the entities of a class. It queries the mapped properties that have the `#[EventBegin]`
and `#[EventEnd]` attributes:

```php
use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MeetingRepository::class)]
class Meeting
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column]
    #[EventBegin]
    public \DateTimeImmutable $startsAt;

    #[ORM\Column(nullable: true)]
    #[EventEnd]
    public ?\DateTimeImmutable $endsAt = null;

    #[ORM\Column]
    public bool $cancelled = false;
}
```

```php
use CalendR\Bridge\Doctrine\ORM\DoctrineEventProvider;

$manager->addProvider('meetings', new DoctrineEventProvider($entityManager, Meeting::class));
```

When the attributes are on methods, on unmapped properties or in an embeddable, give the names of the fields:

```php
new DoctrineEventProvider($entityManager, Meeting::class, beginField: 'period.begin', endField: 'period.end');
```

The query compares the stored values. If a property has a `get` hook that changes the date, the query does not see it.

### Customizing the query

The query builder to start from can be given by a method of the repository. It receives the options given to
`getEvents()`:

```php
new DoctrineEventProvider($entityManager, Meeting::class, queryBuilderMethod: 'createCalendarQueryBuilder');
```

```php
class MeetingRepository extends EntityRepository
{
    public function createCalendarQueryBuilder(array $options): QueryBuilder
    {
        return $this->createQueryBuilder('m')->andWhere('m.cancelled = false');
    }
}
```

`queryBuilderMethod` also accepts a closure, to call any other object:

```php
new DoctrineEventProvider($entityManager, Meeting::class, queryBuilderMethod: $meetingQueries->forCalendar(...));
```

### Discovering entities

`#[AsEvent]` marks an entity as a source of events. Both arguments are optional, the provider is named after the class
by default:

```php
#[ORM\Entity(repositoryClass: MeetingRepository::class)]
#[AsEvent(provider: 'meetings', options: [DoctrineEventProvider::QUERY_BUILDER_METHOD => 'createCalendarQueryBuilder'])]
class Meeting
{
    // ...
}
```

With the Symfony bundle, the query builder can come from a method of any service, even private. Give the service id and
the name of the method, which also receives the options:

```php
#[AsEvent(options: [DoctrineEventProvider::QUERY_BUILDER_METHOD => [MeetingQueries::class, 'forCalendar']])]
```

This works when the entity is in a directory loaded by `services.yaml`, like `src/` in a new application. If the
application excludes `src/Entity/`, add the `calendr.event_query_builder` tag to the service.

The Symfony bundle registers these entities by itself. Without it, give the Doctrine registry to a provider source:

```php
use CalendR\Bridge\Doctrine\ORM\DoctrineEventClassLocator;
use CalendR\Bridge\Doctrine\ORM\DoctrineProviderSource;

$manager->addProviderSource(new DoctrineProviderSource($registry, new DoctrineEventClassLocator($registry)));
```

`Psr6CacheEventClassLocator` decorates the locator to keep the list of classes in a PSR-6 cache.

Symfony
-------

The bundle requires Symfony 7.4 or newer. Register it in `config/bundles.php`:

```php
return [
    // ...
    CalendR\Bridge\Symfony\Bundle\CalendRBundle::class => ['all' => true],
];
```

The first day of the week is the only option, from 0 (Sunday) to 6 (Saturday):

```yaml
# config/packages/calendr.yaml
calendr:
    periods:
        default_first_weekday: 1
```

These services can be autowired by their class name:

| Class                          | Alias                   |
|--------------------------------|-------------------------|
| `CalendR\Calendar`             | `calendr`               |
| `CalendR\Period\PeriodFactory` | `calendr.factory`       |
| `CalendR\Event\EventManager`   | `calendr.event_manager` |
| `CalendR\Event\EventMatcher`   | `calendr.event_matcher` |

Entities that have the `#[AsEvent]` attribute are registered as providers. So are the autoconfigured services that
implement `ProviderInterface`: their name is the service id, unless the tag gives another one:

```yaml
services:
    App\Calendar\MeetingProvider:
        tags:
            - { name: calendr.event_provider, alias: api }
```

To read the events of classes you cannot modify, make `CalendR\Event\Bounds\EventBoundsExtractorInterface` an alias of
your own extractor.

Twig
----

The bundle registers the extension. Without it: `$twig->addExtension(new CalendRExtension($calendar))`, from the
`CalendR\Bridge\Twig` namespace.

| Function                                         | Result                                                                    |
|--------------------------------------------------|---------------------------------------------------------------------------|
| `calendr_year(year)`                             | a year                                                                    |
| `calendr_month(year, month)`                     | a month                                                                   |
| `calendr_week(year, week)`                       | a week                                                                    |
| `calendr_day(year, month, day)`                  | a day                                                                     |
| `calendr_events(period, options)`                | the events of the period                                                  |
| `calendr_event_overlaps(event, period)`          | true if a part of the event happens during the period                     |
| `calendr_event_is_during(event, period)`         | true if the whole event happens during the period                         |
| `calendr_event_contains(event, period_or_date)`  | true if the event lasts for the whole period, or is happening at the date |

The first four also accept a date, like the methods of `Calendar`.

A calendar page:

```twig
{% set month = calendr_month(2025, 1) %}
{% set events = calendr_events(month.extendedMonth) %}

<table>
    {% for week in month %}
        <tr>
            {% for day in week %}
                <td class="{{ month.includes(day) ? 'inside' : 'outside' }}">
                    {{ day.format('d') }}
                    {% for event in events.find(day) %}
                        <p>{{ event.title }}</p>
                    {% endfor %}
                </td>
            {% endfor %}
        </tr>
    {% endfor %}
</table>
```

`calendr_events()` asks the providers each time it is called: call it once, then search in the collection.

Timezones
---------

A period is in the timezone of the date it is built from. `$calendar->getMonth(2025, 1)` uses the default timezone of
PHP; give a date to use another one:

```php
$paris = new \DateTimeZone('Europe/Paris');
$month = $calendar->getMonth(new \DateTimeImmutable('2025-01-01', $paris));
```

* Dates are compared as instants: in January, an event that begins at 23:30 UTC happens on the next day in Paris.
* A day lasts 23 or 25 hours when the time changes. Where the change happens at midnight (Chile, Egypt, Lebanon...),
  the day can begin at 01:00.
* `IndexedCollection` groups the events by day in the default timezone of PHP. To use another one:
  `new IndexedCollection(timezone: $paris)`.
* `DoctrineEventProvider` considers that the stored dates are in the default timezone of PHP, like Doctrine does.

Known limits:

* `getDatePeriod()` is the native `DatePeriod`: after a day that begins at 01:00, its dates are at 01:00 too. Iterate
  over the period, or use `Month::getDays()`.
* Where the time changes by less than an hour (Australia/Lord_Howe), iterating over the hours of the day of the change
  throws a `NotAnHour` exception.
* Where the time goes back at midnight, 00:00 happens twice. A day built from the second one misses its first hour.

Contributing
------------

The tests and the quality tools run with [Dagger](https://dagger.io):

```bash
make test     # PHPUnit
make lint     # Mago linter
make analyze  # Mago static analysis
make cs       # PHP-CS-Fixer
```

License
-------

This library is licensed under the MIT License.
