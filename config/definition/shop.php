<?php

declare(strict_types=1);

use Symfony\Component\Config\Definition\Builder\NodeBuilder;

/*
 * Selling what is in the catalogue, off by default.
 */
return static function (NodeBuilder $options): void {
    $options->arrayNode('shop')
        ->info('The shop: prices, cart, checkout and shipping for the products of the catalogue.')
        ->addDefaultsIfNotSet()
        ->children()
        ->booleanNode('enabled')
        ->info('True adds the shop and its admin. It needs catalog.enabled and commerce.enabled.')
        ->defaultFalse()
        ->end()
        ->booleanNode('selling')
        ->info('False takes no new orders and shows no prices, while the orders there are can be handled: for moving to another shop.')
        ->defaultTrue()
        ->end()
        ->integerNode('max_cart_changes')
        ->info('Changes to carts per IP address per spam_protection.interval; 0 disables the limit.')
        ->defaultValue(600)
        ->min(0)
        ->end()
        ->integerNode('cart_days')
        ->info('Days after its last change that a cart is kept, in the visitor\'s cookie and in the database.')
        ->defaultValue(30)
        ->min(1)
        ->max(365)
        ->end()
        ->end()
        ->end();
};
