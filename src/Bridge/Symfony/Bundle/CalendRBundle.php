<?php

declare(strict_types=1);

namespace CalendR\Bridge\Symfony\Bundle;

use CalendR\Bridge\Symfony\Bundle\DependencyInjection\CalendRExtension;
use CalendR\Bridge\Symfony\Bundle\DependencyInjection\Compiler\DoctrineEventDiscoveryPass;
use CalendR\Bridge\Symfony\Bundle\DependencyInjection\Compiler\EventProviderPass;
use CalendR\Event\Attribute\AsEvent;
use CalendR\Event\Provider\ProviderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class CalendRBundle extends Bundle
{
    /**
     * The parent method only accepts an extension whose alias is "calend_r".
     */
    #[\Override]
    public function getContainerExtension(): ExtensionInterface
    {
        return new CalendRExtension();
    }

    #[\Override]
    public function build(ContainerBuilder $container): void
    {
        $container->registerForAutoconfiguration(ProviderInterface::class)->addTag(EventProviderPass::TAG);
        $container->registerAttributeForAutoconfiguration(AsEvent::class, DoctrineEventDiscoveryPass::configureEvent(...));

        $container->addCompilerPass(new EventProviderPass());
        $container->addCompilerPass(new DoctrineEventDiscoveryPass());
    }
}
