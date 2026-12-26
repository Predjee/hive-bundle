<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Symfony;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Catalog\Application\Connection\ConnectedPrice;
use Yiggle\Hive\Catalog\Application\Connection\ConnectedShopInterface;

/**
 * Without a connected shop there is no price of one to filter on, so the search index gets no field for it.
 *
 * @internal
 */
final readonly class UnusedConnectionsPass implements CompilerPassInterface
{
    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        if ($container->findTaggedServiceIds(ConnectedShopInterface::class) === [] && $container->hasDefinition(ConnectedPrice::class)) {
            $container->removeDefinition(ConnectedPrice::class);
        }
    }
}
