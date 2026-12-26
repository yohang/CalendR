# CalendR

**A modern, object-oriented calendar management library for PHP 8.3+.**

CalendR provides a clean, immutable, and iterable API to manipulate time periods (Years, Months, Weeks, Days...) and manage associated events.

[![CI Status](https://github.com/yohang/CalendR/actions/workflows/ci.yml/badge.svg)](https://github.com/yohang/CalendR/actions/workflows/ci.yml)
[![Coverage Status](https://coveralls.io/repos/github/yohang/CalendR/badge.svg?branch=main)](https://coveralls.io/github/yohang/CalendR?branch=main)
[![Mutation testing badge](https://img.shields.io/endpoint?style=flat&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fyohang%2FCalendR%2Fmain)](https://dashboard.stryker-mutator.io/reports/github.com/yohang/CalendR/main)

## ✨ Features

* **Object-Oriented Periods:** Manipulate `Year`, `Month`, `Week`, `Day` as objects, not strings or timestamps.
* **Fully Iterable:** Iterate over a Year to get Months, a Month to get Weeks, or a Week to get Days, using native `foreach` loops.
* **Immutable by Design:** Based on `DateTimeImmutable`, ensuring safe date manipulations.
* **Event Management:** Fetch and aggregate events from multiple sources (Doctrine, API, etc.) for any period.
* **Zero Dependencies:** The core library has no external dependencies.
* **Framework Integrations:** Includes a Symfony Bundle and Twig extensions.

## 📦 Installation

```bash
composer require yohang/calendr
```

## 🚀 Usage

### 1. Navigating Time

The Calendar class is your main entry point. It acts as a factory to create periods configured with your preferences (e.g., first day of the week).

```php
<?php

use CalendR\Calendar;

$calendar = new Calendar();

// Get a specific year
$year = $calendar->getYear(2025);

foreach ($year as $month) {
    echo $month->format('F Y') . "\n";

    // A month gives its weeks, a week gives its days
    foreach ($month as $week) {
        foreach ($week as $day) {
            // ...
        }
    }
}
```

### 2. Working with Periods

Every period object implements PeriodInterface, providing powerful methods:

```php
<?php

$month = $calendar->getMonth(2025, 1); // January 2025

// Check containment
if ($month->contains(new \DateTimeImmutable('2025-01-15'))) {
    echo "We are in the middle of the month!";
}

// Navigation
$nextMonth = $month->getNext(); // February 2025
$prevMonth = $month->getPrevious(); // December 2024

// DatePeriod compatibility
foreach ($month->getDatePeriod() as $date) {
    // $date is a DateTimeImmutable
}
```

### 3. Managing Events

CalendR can attach events to any period. An event is any object CalendR can read a begin and an end from;
events come from one or more providers registered in the `EventManager`.

Events and periods are `[begin, end[` intervals: the begin is included, the end is excluded. An event that ends
at midnight does not belong to the next day. An event without end is an instant, located at its begin.

#### Declare your Event

Put the `#[EventBegin]` and `#[EventEnd]` attributes on the properties (whatever their visibility, with or without
hooks) or on the methods that hold the dates. No interface, no base class:

```php
<?php

use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;

class Meeting
{
    public function __construct(
        #[EventBegin]
        public \DateTimeImmutable $startsAt,
        #[EventEnd] // optional: without end, or with a null end, the event is an instant
        public ?\DateTimeImmutable $endsAt = null,
    ) {}
}
```

Two other ways give the same result:

* implement `CalendR\Event\EventInterface` (`getBegin()` and `getEnd()`), or use the ready-made `CalendR\Event\Event`;
* for classes you cannot modify, give closures to a `CallbackBoundsExtractor`:

```php
<?php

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
    ChainBoundsExtractor::createDefault(), // EventInterface, then attributes
]));

$manager = new EventManager(matcher: $matcher);
```

#### Create a Provider

```php
<?php

use CalendR\Event\Provider\ProviderInterface;

class MyProvider implements ProviderInterface
{
    public function getEvents(\DateTimeInterface $begin, \DateTimeInterface $end, array $options = []): array
    {
        // Query your database or API here using $begin and $end
        return [
            new Meeting(new \DateTimeImmutable('2025-01-15 10:00'), new \DateTimeImmutable('2025-01-15 11:00')),
        ];
    }
}
```

#### Retrieve Events

```php
<?php

$manager = $calendar->getEventManager();
$manager->addProvider('my_source', new MyProvider());

$month = $calendar->getMonth(2025, 1);
$events = $manager->find($month);

foreach ($events as $event) {
    // ...
}

// Events of a day or at a date, among the ones of the month
$events->find($calendar->getDay(2025, 1, 15));
$events->find(new \DateTimeImmutable('2025-01-15 10:30'));
```

#### Compare Events and Periods

```php
<?php

use CalendR\Event\EventMatcher;

$matcher = new EventMatcher();

$matcher->overlaps($event, $day);       // a part of the event happens during the day
$matcher->isDuring($event, $day);       // the whole event happens during the day
$matcher->containsPeriod($event, $day); // the event lasts for the whole day
$matcher->contains($event, $date);      // the event is happening at this date
```

#### Doctrine ORM

`DoctrineEventProvider` provides the entities of a class. The queried fields are the mapped properties that have
the `#[EventBegin]` and `#[EventEnd]` attributes:

```php
<?php

use CalendR\Bridge\Doctrine\ORM\DoctrineEventProvider;
use CalendR\Event\Attribute\AsEvent;
use CalendR\Event\Attribute\EventBegin;
use CalendR\Event\Attribute\EventEnd;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MeetingRepository::class)]
#[AsEvent(provider: 'meetings', options: [DoctrineEventProvider::QUERY_BUILDER_METHOD => 'createCalendarQueryBuilder'])] // both optional
class Meeting
{
    #[ORM\Column]
    #[EventBegin]
    public \DateTimeImmutable $startsAt;

    #[ORM\Column(nullable: true)]
    #[EventEnd]
    public ?\DateTimeImmutable $endsAt = null;
}

$manager->addProvider('meetings', new DoctrineEventProvider($entityManager, Meeting::class));
```

* `options` of `#[AsEvent]` are free: each provider reads the ones it knows. `DoctrineEventProvider` reads
  `query_builder_method` (the `DoctrineEventProvider::QUERY_BUILDER_METHOD` constant), the name of a method of the
  entity repository. It receives the options given to `find()` and returns the `QueryBuilder` the date conditions
  are added to: use it for joins and filters.
* When the attributes are on methods, on properties that are not mapped, or on an embeddable, give the fields:
  `new DoctrineEventProvider($entityManager, Meeting::class, beginField: 'period.begin', endField: 'period.end')`.
* A hooked property must be backed to be mapped, and the query compares the stored value: a `get` hook that
  changes the date makes the query and CalendR disagree.

### 4. Timezones

A period lives in the timezone of the date it is built from. The integer forms, like `$calendar->getMonth(2025, 1)`,
use the default timezone of PHP; give a date to choose another one:

```php
<?php

$paris = new \DateTimeZone('Europe/Paris');
$month = $calendar->getMonth(new \DateTimeImmutable('2025-01-01', $paris));
```

* Periods and events are compared as instants: an event that begins at 23:30 UTC belongs to the next day of a
  calendar in Paris. Two periods are equal when they begin at the same instant, whatever their timezones.
* A day begins with its first instant. Where daylight saving time starts at midnight (Chile, Egypt, Lebanon, Cuba,
  the Azores...), 00:00 does not exist on that day and the day begins at 01:00. A day lasts 23 or 25 hours when the
  time changes.
* `IndexedCollection` indexes the events by day in the default timezone of PHP. Give it the timezone of your
  calendar when it is another one: `new IndexedCollection(timezone: $paris)`.
* `DoctrineEventProvider` compares the period with the stored values in the default timezone of PHP, the one
  Doctrine reads the dates in. A date field without time is midnight in this timezone.

Known limits:

* `getDatePeriod()` is the `DatePeriod` of PHP: after a day that begins at 01:00, its dates are at 01:00 too.
  Iterate over the period, or use `Month::getDays()`.
* Where the time changes by less than an hour (Australia/Lord_Howe), iterating over the hours of the day of the
  change throws a `NotAnHour` exception.
* Where the time goes back at midnight, 00:00 happens twice: a day built from the second one misses its first hour.

## 🧩 Symfony & Twig Integration

If you use Symfony (7.4 or newer), the bundle is automatically configured.

With Doctrine ORM, every entity that has the `#[AsEvent]` attribute is an event provider: nothing to register.
Your own providers only have to implement `ProviderInterface` (they are autoconfigured with the `calendr.event_provider` tag).

```yaml
# config/packages/calendr.yaml
calendr:
    periods:
        default_first_weekday: 1 # Monday
```

### Twig Functions

You can access periods directly in your templates:

```twig
{# Iterate over days of the current month #}
{% set month = calendr_month(2025, 1) %}

<table>
    {% for week in month %}
        <tr>
            {% for day in week %}
                <td>
                    {{ day.begin|date('d') }}
                    
                    {# Fetch events for this specific day #}
                    {% for event in calendr_events(day) %}
                        <span class="event">{{ event.title }}</span>
                    {% endfor %}
                </td>
            {% endfor %}
        </tr>
    {% endfor %}
</table>
```

`calendr_events()` queries the providers each time it is called. For a whole month, fetch the events once and
search in the collection:

```twig
{% set events = calendr_events(month) %}

{% for event in events.find(day) %}
    <span class="event{{ calendr_event_is_during(event, day) ? '' : ' continued' }}">{{ event.title }}</span>
{% endfor %}
```

| Function | Result |
|---|---|
| `calendr_event_overlaps(event, period)` | a part of the event happens during the period |
| `calendr_event_is_during(event, period)` | the whole event happens during the period |
| `calendr_event_contains(event, period_or_date)` | the event lasts for the whole period, or is happening at the date |

