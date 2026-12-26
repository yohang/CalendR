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
 * Added `ProviderSourceInterface` and `EventManager::addProviderSource()` for providers that are only asked for
   when events are searched
 * Added the `calendr_event_overlaps`, `calendr_event_is_during` and `calendr_event_contains` Twig functions
 * Providers return instant events located exactly at the begin of the period
 * [BC break] Removed `EventTrait`, `EventInterface::contains()`, `::containsPeriod()` and `::isDuring()`
 * [BC break] Removed `PeriodInterface::containsEvent()`
 * [BC break] Removed the `Bridge\Doctrine\ORM\EventRepository` trait
 * [BC break] Collections and providers accept and return `object` instead of `EventInterface`
 * [BC break] Dropped support for PHP < 8.3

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
