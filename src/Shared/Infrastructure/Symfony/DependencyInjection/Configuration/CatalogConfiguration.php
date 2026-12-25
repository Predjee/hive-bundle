<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Configuration;

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;

/**
 * `yiggle_hive.catalog`: the product catalogue, off by default.
 *
 * @internal
 */
final class CatalogConfiguration
{
    private function __construct()
    {
    }

    public static function node(): ArrayNodeDefinition
    {
        $node = new TreeBuilder('catalog')->getRootNode();
        \assert($node instanceof ArrayNodeDefinition);
        $node->info('The product catalogue: products, variants, properties and categories.')
            ->addDefaultsIfNotSet()
            ->children()
            ->booleanNode('enabled')
            ->info('True adds the catalogue and its admin.')
            ->defaultFalse()
            ->end()
            ->booleanNode('count_stock')
            ->info('False when another system counts the stock through StockInterface: editors get no fields to fill in.')
            ->defaultTrue()
            ->end();

        return $node;
    }
}
