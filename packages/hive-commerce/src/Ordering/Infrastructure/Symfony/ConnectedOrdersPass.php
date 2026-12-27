<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Infrastructure\Symfony;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Ordering\Application\Connection\ConnectedOrdersInterface;
use Yiggle\Hive\Ordering\Application\Handover\Message\TellOtherSystems;
use Yiggle\Hive\Shared\Application\Check\SetupCheckParameters;

/**
 * Only a site with a connected system has to send its orders over the queue, so only there the setup check asks for it.
 *
 * @internal
 */
final readonly class ConnectedOrdersPass implements CompilerPassInterface
{
    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        if ($container->findTaggedServiceIds(ConnectedOrdersInterface::class) !== []) {
            SetupCheckParameters::addQueuedMessages($container, TellOtherSystems::class);
        }
    }
}
