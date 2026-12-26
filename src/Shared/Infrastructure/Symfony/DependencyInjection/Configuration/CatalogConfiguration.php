<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Configuration;

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\NodeDefinition;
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
            ->append(self::currency())
            ->booleanNode('count_stock')
            ->info('Whether editors fill in the stock. Null: they do when something is sold. False when another system counts, through StockInterface.')
            ->defaultNull()
            ->end();

        return $node;
    }

    private static function currency(): NodeDefinition
    {
        $node = new TreeBuilder('currency', 'scalar')->getRootNode();
        $node->info('The currency of every price, as an ISO 4217 code. Prices entered in another currency are kept but not used.');
        $node->defaultValue('EUR')
            ->validate()
            ->ifTrue(static fn (mixed $code): bool => ! \is_string($code) || preg_match('/^[A-Z]{3}$/D', $code) !== 1)
            ->thenInvalid('%s is not a currency code of three capitals, such as EUR.')
            ->end();
        $node->example('EUR');

        return $node;
    }
}
