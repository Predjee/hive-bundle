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
        ->integerNode('page_size')
        ->info('Products on one page of a category and of the search.')
        ->defaultValue(24)
        ->min(1)
        ->max(100)
        ->end()
        ->integerNode('linked_products')
        ->info('How many products a product page shows of each property that links products, and of what fits it.')
        ->defaultValue(12)
        ->min(1)
        ->max(50)
        ->end()
        ->scalarNode('picture_format')
        ->info('The Sulu image format of a product in a list, the cart and a form: one of yours, or one of Sulu.')
        ->defaultValue('sulu-400x400')
        ->cannotBeEmpty()
        ->end()
        ->end()
        ->end();
};
