<?php

declare(strict_types=1);

namespace CalendR\Test\Bridge\Doctrine\ORM;

use CalendR\Bridge\Doctrine\ORM\DoctrineEventClassLocator;
use CalendR\Test\Fixtures\Event\DiscoverableEvent;
use CalendR\Test\Fixtures\Event\PropertyEvent;
use CalendR\Test\Fixtures\Event\UnnamedDiscoverableEvent;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\Mapping\ClassMetadata;
use Doctrine\Persistence\Mapping\ClassMetadataFactory;
use Doctrine\Persistence\ObjectManager;
use PHPUnit\Framework\TestCase;

final class DoctrineEventClassLocatorTest extends TestCase
{
    public function testAClassMappedBySeveralManagersIsLocatedOnce(): void
    {
        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerNames')->willReturn(['default' => 'doctrine.default', 'other' => 'doctrine.other']);
        $registry->method('getManager')->willReturnMap([
            ['default', $this->createManager(DiscoverableEvent::class, PropertyEvent::class)],
            ['other', $this->createManager(DiscoverableEvent::class, UnnamedDiscoverableEvent::class)],
        ]);

        $this->assertSame(
            [DiscoverableEvent::class, UnnamedDiscoverableEvent::class],
            (new DoctrineEventClassLocator($registry))->getEventClasses(),
        );
    }

    /**
     * @param class-string ...$classes
     */
    private function createManager(string ...$classes): ObjectManager
    {
        $metadata = [];
        foreach ($classes as $class) {
            $classMetadata = $this->createStub(ClassMetadata::class);
            $classMetadata->method('getName')->willReturn($class);
            $metadata[] = $classMetadata;
        }

        $factory = $this->createStub(ClassMetadataFactory::class);
        $factory->method('getAllMetadata')->willReturn($metadata);

        $manager = $this->createStub(ObjectManager::class);
        $manager->method('getMetadataFactory')->willReturn($factory);

        return $manager;
    }
}
