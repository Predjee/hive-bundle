<?php

declare(strict_types=1);

use Symfony\Component\Config\Definition\Builder\NodeBuilder;

/*
 * The product catalogue, off by default.
 */
return static function (NodeBuilder $options): void {
    $options->arrayNode('catalog')
        ->info('The product catalogue: products, variants, properties and categories.')
        ->addDefaultsIfNotSet()
        ->children()
        ->booleanNode('enabled')
        ->info('True adds the catalogue and its admin.')
        ->defaultFalse()
        ->end()
        ->scalarNode('currency')
        ->info('The currency of every price, as an ISO 4217 code. Prices entered in another currency are kept but not used.')
        ->example('EUR')
        ->defaultValue('EUR')
        ->validate()
        ->ifTrue(static fn (mixed $code): bool => ! \is_string($code) || preg_match('/^[A-Z]{3}$/D', $code) !== 1)
        ->thenInvalid('%s is not a currency code of three capitals, such as EUR.')
        ->end()
        ->end()
        ->booleanNode('count_stock')
        ->info('Whether editors fill in the stock. Null: they do when something is sold. False when another system counts, through StockInterface.')
        ->defaultNull()
        ->end()
        ->end()
        ->end();
};
