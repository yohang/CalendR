<?php

declare(strict_types=1);

namespace CalendR\Bridge\Symfony\Bundle;

use CalendR\Bridge\Symfony\Bundle\DependencyInjection\Compiler\DoctrineEventDiscoveryPass;
use CalendR\Bridge\Symfony\Bundle\DependencyInjection\Compiler\EventProviderPass;
use CalendR\Event\Provider\ProviderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * @psalm-suppress DeprecatedInterface Bundle implements HttpKernel's BundleInterface, deprecated since Symfony 8.1
 */
final class CalendRBundle extends Bundle
{
    #[\Override]
    public function build(ContainerBuilder $container): void
    {
        /** @psalm-suppress RedundantCondition Kept for lowest supported Symfony versions */
        if (method_exists($container, 'registerForAutoconfiguration')) {
            $container->registerForAutoconfiguration(ProviderInterface::class)->addTag(EventProviderPass::TAG);
        }

        $container->addCompilerPass(new EventProviderPass());
        $container->addCompilerPass(new DoctrineEventDiscoveryPass());
    }
}
