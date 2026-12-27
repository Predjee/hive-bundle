<?php

declare(strict_types=1);

namespace Yiggle\HiveWooCommerce;

use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Says which part of Hive to switch on. A pass, as only then the configuration of both bundles has been read.
 *
 * @internal
 */
final readonly class RequiredPartsPass implements CompilerPassInterface
{
    public const string NEEDS = 'hive_woocommerce.needs';

    private const array WHY = [
        'shop' => '"hive_woocommerce.orders", "stock" and "prices" need a shop on this site. Set "yiggle_hive.shop.enabled" to true, or set all three to false to only pick the orders of WooCommerce.',
        'picking' => '"hive_woocommerce.picking" is true, but order picking is off. Set "yiggle_hive.picking.enabled" to true.',
    ];

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        /** @var list<key-of<self::WHY>> $needs */
        $needs = $container->getParameter(self::NEEDS);
        foreach ($needs as $part) {
            if (! $container->hasParameter('yiggle_hive.' . $part . '.enabled') || $container->getParameter('yiggle_hive.' . $part . '.enabled') !== true) {
                throw new InvalidConfigurationException(self::WHY[$part]);
            }
        }
    }
}
