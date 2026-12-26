CHANGELOG
=========

5.0.0
-----

See [UPGRADE-5.0.md](UPGRADE-5.0.md).

 * Events can be any object: added the `#[EventBegin]` and `#[EventEnd]` attributes (properties or methods),
   `EventBoundsExtractorInterface` and its attribute, interface, callback and chain implementations
 * Added `EventMatcher` to compare events with periods and dates, and `Interval`, the single place where the
   `[begin, end[` rules are written
 * Events without end are instants: `EventInterface::getEnd()` can return null, the end of `Event` is optional
 * Added `EventMetadataFactory`, the single place where the `#[AsEvent]`, `#[EventBegin]` and `#[EventEnd]`
   attributes are read
 * Added `DoctrineEventProvider`, and `#[AsEvent]` to discover event entities in the Symfony bundle
   (`EventClassLocatorInterface`, its Doctrine implementation and its PSR-6 cache decorator)
 * The query builder of `DoctrineEventProvider` can be given by a method of the entity repository, a method of any
   service, or a closure
 * Added `ProviderSourceInterface` and `EventManager::addProviderSource()` for providers that are only asked for
   when events are searched
 * Added the `calendr_event_overlaps`, `calendr_event_is_during` and `calendr_event_contains` Twig functions
 * Providers return instant events located exactly at the begin of the period
 * `DoctrineEventProvider` gives the bounds of the period to the database with the type of the queried fields
   (date fields, custom types, including the ones that replace a Doctrine type), and the kind of date, mutable or
   immutable, that this type accepts
 * Fixed `Month::getExtendedMonth()`, which did not contain the last day of the last week of the month
 * Fixed `Range::equals()`, which only compared the begins
 * Fixed the days, weeks, months and years of the timezones where daylight saving time starts at midnight
   (`NotADay` was thrown): a day begins with its first instant, which is 01:00 when 00:00 does not exist
 * Fixed `DoctrineEventProvider` for the periods that are not in the default timezone: the bounds are written in
   the timezone the stored dates are read in
 * Fixed `Range::getNext()` and `Range::getPrevious()` when the bounds are in two timezones
 * Added the `$timezone` argument of `IndexedCollection`
 * Fixed the `default_first_weekday` option of the Symfony bundle, which was ignored by the `PeriodFactory` service
   until the `Calendar` service was instantiated
 * Fixed a `TypeError` in `Psr16CacheProvider` when a cache entry expires while it is read
 * [BC break] The end of `Month::getExtendedMonth()` is the first day of the following week (excluded)
 * [BC break] `EventManager::find()` throws a `DuplicateProvider` exception when two providers that come from
   provider sources have the same name
 * [BC break] Periods are equal when they begin at the same instant: `equals()` no longer compares local times
 * [BC break] `IndexedCollection` converts the dates to its timezone, the default one unless given, before it
   indexes them
 * [BC break] `Minute`, `Hour`, `Day`, `Week`, `Month` and `Year` refuse a begin with microseconds, like `Second`
 * [BC break] Removed `EventTrait`, `EventInterface::contains()`, `::containsPeriod()` and `::isDuring()`
 * [BC break] Removed `PeriodInterface::containsEvent()`
 * [BC break] Removed the `Bridge\Doctrine\ORM\EventRepository` trait
 * [BC break] Collections and providers accept and return `object` instead of `EventInterface`
 * [BC break] Removed the unused `Event\Exception\NotFound`, `Period\Exception\InvalidArgument` and
   `Period\Exception\NotAWeekday` exceptions
 * [BC break] Removed `ArrayProvider::all()`, `::getIterator()` and `::count()`
 * [BC break] Removed the `getYear()`, `getMonth()`, `getWeek()`, `getDay()` and `getEvents()` methods of the Twig
   extension (the Twig functions are unchanged), and renamed its `$factory` constructor argument to `$calendar`
 * [BC break] `AggregateProvider` throws a `TypeError` instead of an `InvalidArgumentException` when it is given
   something that is not a provider
 * [BC break] The configuration key of the Symfony bundle is `calendr` instead of `calend_r`
 * [BC break] Dropped support for PHP < 8.3
 * [BC break] Dropped support for Symfony < 7.4

4.0.0
-----

 * Simplified date comparisons
 * Removed all internal usage of \DateTime in favor of \DateTimeImmutable
 * Added enum DayOfWeek
 * Renamed Indexed and Basic classes
 * Renamed Cache provider and made it use PSR-16 instead of doctrine/cache
 * Added full type and generic types (psalm based)
 * Made Factory optional again, non-week based period does not need it at all.
 * Simplified iterators via \IteratorAggregate
 * Moved CI to GitHub Actions & Dagger
 * Dropped support for PHP < 8.2
 * Dropped support for Twig < 3
 

2.2.0
-----

 * Added `CalendR\Bridge` namespace and deprecated `CalendR\Extension` (no BC-break)
 * Removing `CalendR` directories to use full PSR-4 structure
 * Introduced built-in Symfony Bundle

2.1.2
-----

 * Made compatible with Symfony 4 / Twig 2
 * Deprecated Silex Service provider 
 * Fixed a bug in events
 * Removed custom test bootstrap and migrated to PSR-4

2.1.0
-----
 * Made compatible with PHP 7.1+
 * Updated to PHPUnit >= 4

2.0.0
-----

 * Non-strict mode does not exists anymore (use the factory / calendar to create periods)
 * No more google calendar provider (hard to maintain and a bit out of the scope of this library)
 * Removed first-monday / last-sunday in favor of first weekday / last weekday
 * Factory argument is now mandatory for period instantiation
